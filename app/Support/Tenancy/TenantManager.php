<?php

namespace App\Support\Tenancy;

/**
 * Hält den aktuellen Mandanten-Kontext der laufenden Anfrage.
 *
 * - Kunde:  auf genau einen Mandanten (tenant_id) eingeschränkt.
 * - Admin:  uneingeschränkt ("unrestricted") – sieht alle Mandanten.
 *
 * Wird als Singleton im Container gehalten und von der
 * SetTenantContext-Middleware befüllt.
 */
class TenantManager
{
    protected ?int $tenantId = null;

    protected bool $unrestricted = false;

    public function setTenantId(?int $tenantId): void
    {
        $this->tenantId = $tenantId;
        $this->unrestricted = false;
    }

    public function tenantId(): ?int
    {
        return $this->tenantId;
    }

    public function setUnrestricted(bool $value = true): void
    {
        $this->unrestricted = $value;
    }

    public function isUnrestricted(): bool
    {
        return $this->unrestricted;
    }
}
