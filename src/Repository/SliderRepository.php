<?php

namespace Netzhirsch\ContaoSliderBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Symfony\Bridge\Doctrine\ManagerRegistry;
use Netzhirsch\ContaoSliderBundle\Entity\Slider;

/**
 * @extends ServiceEntityRepository<Slider>
 *
 * @method Slider|null find($id, $lockMode = null, $lockVersion = null)
 * @method Slider|null findOneBy(array $criteria, array $orderBy = null)
 * @method Slider[]    findAll()
 * @method Slider[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SliderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Slider::class);
    }

    public const BREAKPOINTS = ['xs', 'sm', 'md', 'lg', 'xl', 'xxl'];

    /**
     * Der Datensatz eines Breakpoints. Gibt es mehrere, gilt immer der älteste.
     */
    public function findOneByBreakpoint(int $contentElementId, string $breakpoint): ?Slider
    {
        return $this->findOneBy(
            ['contentElementId' => $contentElementId, 'breakpoint' => $breakpoint],
            ['id' => 'ASC']
        );
    }

    /**
     * Höchstens ein Datensatz je Breakpoint, in der Reihenfolge xs bis xxl.
     * Formular, JavaScript und Kopieren müssen dieselben Datensätze verwenden.
     *
     * @return Slider[] Schlüssel ist der Breakpoint
     */
    public function findByContentElement(int $contentElementId): array
    {
        $found = [];
        foreach ($this->findBy(['contentElementId' => $contentElementId], ['id' => 'ASC']) as $slider) {
            $found[$slider->getBreakpoint()] ??= $slider;
        }

        $sorted = [];
        foreach (self::BREAKPOINTS as $breakpoint) {
            if (isset($found[$breakpoint])) {
                $sorted[$breakpoint] = $found[$breakpoint];
            }
        }

        return $sorted;
    }
}
