<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Currency;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Currency>
 */
class CurrencyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Currency::class);
    }

    public function findByCodeAndType(string $currency, string $type): ?Currency
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.currency = :currency')
            ->andWhere('c.type = :type')
            ->setParameter('currency', $currency)
            ->setParameter('type', $type)
            ->orderBy('c.returnAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return Currency[]
     */
    public function findLatestByType(string $type): array
    {
        $subQuery = $this->createQueryBuilder('sub')
            ->select('MAX(sub.returnAt)')
            ->andWhere('sub.type = :type')
            ->getDQL();

        return $this->createQueryBuilder('c')
            ->andWhere('c.type = :type')
            ->andWhere("c.returnAt = ({$subQuery})")
            ->setParameter('type', $type)
            ->getQuery()
            ->getResult();
    }

    public function upsert(Currency $currency): void
    {
        $existing = $this->findOneBy([
            'currency' => $currency->getCurrency(),
            'type'     => $currency->getType(),
            'returnAt' => $currency->getReturnAt(),
        ]);

        if ($existing !== null) {
            $existing->setName($currency->getName());
            $existing->setNominal($currency->getNominal());
            $existing->setRate($currency->getRate());
            $existing->setNumCode($currency->getNumCode());
            $this->getEntityManager()->flush();
            return;
        }

        $this->getEntityManager()->persist($currency);
        $this->getEntityManager()->flush();
    }
}
