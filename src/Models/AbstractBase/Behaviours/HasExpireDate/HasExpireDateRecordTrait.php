<?php

declare(strict_types=1);

namespace ByTIC\Hello\Models\AbstractBase\Behaviours\HasExpireDate;

use DateTimeImmutable;

trait HasExpireDateRecordTrait
{
    public function setExpiresAt($value): void
    {
        if ($value !== null && $value !== '') {
            $this->setExpiryDateTime(new DateTimeImmutable($value));
        } else {
            unset($this->expiryDateTime);
        }
        $this->setDataValue('expires_at', $value);
    }

    public function insert()
    {
        $this->expires_at = $this->getExpiryDateTime()->format('Y-m-d H:i:s');
        return parent::insert();
    }

    public function update()
    {
        if (isset($this->expiryDateTime)) {
            $this->expires_at = $this->getExpiryDateTime()->format('Y-m-d H:i:s');
        }
        return parent::update();
    }
}
