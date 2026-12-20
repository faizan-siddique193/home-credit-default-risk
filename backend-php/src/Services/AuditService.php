<?php

declare(strict_types=1);

namespace CreditLens\Services;

use CreditLens\Storage\JsonStore;

final class AuditService
{
    public function __construct(private readonly JsonStore $store)
    {
    }

    /**
     * @param array<string, mixed>|null $details
     */
    public function record(
        string $action,
        string $target,
        ?string $ipAddress = null,
        ?array $details = null,
    ): void {
        $this->store->update('audit_logs', static function (array $records) use ($action, $target, $ipAddress, $details): array {
            $records[] = [
                'id' => JsonStore::uuid4(),
                'user_id' => null,
                'action' => $action,
                'target' => $target,
                'ip_address' => $ipAddress,
                'details' => $details,
                'created_at' => JsonStore::nowUtc(),
            ];
            return [$records, null];
        });
    }
}
