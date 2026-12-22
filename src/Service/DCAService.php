<?php

namespace Netzhirsch\ContaoSliderBundle\Service;

use Contao\ContentModel;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Netzhirsch\ContaoSliderBundle\Entity\Slider;
use Netzhirsch\ContaoSliderBundle\Repository\SliderRepository;
use Netzhirsch\ContaoSliderBundle\SliderDatabase;

readonly class DCAService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private readonly  SliderDatabase $sliderDatabase
    )
    {
    }

    public function cloneByContent(
        SliderRepository $repository,
        int $id,
        int $newId
    ): void
    {
        $entities = $repository->findByContentElement($id);
        if (empty($entities)) {
            foreach (SliderRepository::BREAKPOINTS as $breakpoint) {
                $newEntity = new Slider();
                $newEntity->setBreakpoint($breakpoint);
                $entities[] = $newEntity;
            }
        }
        $this->cloneEntities($repository, $entities, $newId);
    }

    /**
     * @param Slider[] $entities
     */
    private function cloneEntities(
        SliderRepository $repository,
        array $entities,
        int $newId
    ): void {
        // Datensätze, die bereits an der neuen ID hängen, sind Altlasten und würden die Kopie verdrängen
        foreach ($repository->findBy(['contentElementId' => $newId]) as $stale) {
            $this->entityManager->remove($stale);
        }
        foreach ($entities as $entity) {
            $newEntity = clone $entity;
            $newEntity->setContentElementId($newId);
            $this->entityManager->persist($newEntity);
        }
        $this->entityManager->flush();
        // erst nach dem Speichern, sonst findet die Erzeugung die neuen Datensätze nicht
        $this->sliderDatabase->updateSliderJavaScriptByContent($newId);
    }

    public function cloneByArticle(
        string $type,
        int $id,
        int $newId,
        SliderRepository $repository,
    ): void {
        $ids = $this->contentIdsOfArticle($type, $id);
        $newIds = $this->contentIdsOfArticle($type, $newId);

        foreach ($ids as $key => $contentElementId) {
            $entities = $repository->findByContentElement($contentElementId);
            if (empty($entities) || !isset($newIds[$key])) {
                continue;
            }
            $this->cloneEntities($repository, $entities, $newIds[$key]);
        }
    }

    /**
     * @return int[]
     */
    private function contentIdsOfArticle(string $type, int $articleId): array
    {
        // ptable ist nötig, weil z. B. News-Inhalte dieselbe pid wie ein Artikel haben können
        $contents = ContentModel::findBy(
            ['pid=?', 'ptable=?', 'type=?'],
            [$articleId, 'tl_article', $type],
            ['order' => 'sorting ASC']
        ) ?? [];
        $ids = [];
        foreach ($contents as $content) {
            $ids[] = (int) $content->id;
        }

        return $ids;
    }

    public function deleteByContent(
        ServiceEntityRepository $repository,
        int $id
    )
    {
        $entity = $repository->findOneBy(['contentElementId' => $id]);
        if (!empty($entity)) {
            $this->entityManager->remove($entity);
        }
    }

    public function deleteByArticle(
        string $type,
        int $id,
        ServiceEntityRepository $repository
    ): void {

        $this->deleteEntityFromContent($type, $id, $repository);
    }

    private function deleteEntityFromContent(
        string $type,
        int $id,
        ServiceEntityRepository $repository
    ): void {
        $ids = $this->contentIdsOfArticle($type, $id);
        if (empty($ids)) {
            return;
        }

        $entities = $repository->findBy(['contentElementId' => $ids]);

        if (!empty($entities)) {
            foreach ($entities as $entity) {
                $this->entityManager->remove($entity);
            }
        }
    }
}