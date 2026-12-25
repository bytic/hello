<?php

declare(strict_types=1);

namespace ByTIC\Hello\Models\AbstractBase\Behaviours\HasRevoked;

trait HasRevokedRecordsTrait
{
    // ByTIC converts zero to '' or NULL, which loses the boolean in strict MySQL.
    public function getQueryModelData($model)
    {
        $data = parent::getQueryModelData($model);
        if (array_key_exists('revoked', $data)) {
            $data['revoked'] = (int) $model->getAttribute('revoked');
        }
        return $data;
    }
}
