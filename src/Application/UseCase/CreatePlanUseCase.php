<?php

declare(strict_types=1);

namespace Ttpryg\SubscriptionEngine\Application\UseCase;

use Closure;
use Psr\EventDispatcher\EventDispatcherInterface;
use Ttpryg\SubscriptionEngine\Application\DTO\CreatePlanRequest;
use Ttpryg\SubscriptionEngine\Domain\Entity\Plan;
use Ttpryg\SubscriptionEngine\Domain\Event\PlanCreatedEvent;
use Ttpryg\SubscriptionEngine\Domain\Repository\PlanRepositoryInterface;
use Ttpryg\SubscriptionEngine\Domain\ValueObject\Ulid;

final class CreatePlanUseCase
{
    private readonly ?Closure $transactionManager;

    public function __construct(
        private readonly PlanRepositoryInterface $planRepository,
        private readonly ?EventDispatcherInterface $eventDispatcher = null,
        ?callable $transactionManager = null
    ) {
        $this->transactionManager = $transactionManager !== null ? Closure::fromCallable($transactionManager) : null;
    }

    public function execute(CreatePlanRequest $request): Plan
    {
        $operation = fn (): Plan => $this->doExecute($request);

        return $this->transactionManager instanceof \Closure
            ? ($this->transactionManager)($operation)
            : $operation();
    }

    private function doExecute(CreatePlanRequest $request): Plan
    {
        $planId = $request->id ?? Ulid::generate(Plan::DEFAULT_ID_PREFIX);
        $plan = new Plan(
            id: $planId,
            name: $request->name,
            price: $request->price,
            interval: $request->interval,
            intervalCount: $request->intervalCount,
            currency: $request->currency,
            trialDays: $request->trialDays,
            description: $request->description,
            storeId: $request->storeId
        );

        $this->planRepository->save($plan);
        $this->eventDispatcher?->dispatch(new PlanCreatedEvent($plan));

        return $plan;
    }
}
