<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table         = 'audit_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'actor_user_id', 'action', 'target_type', 'target_ref',
        'metadata_json', 'ip_address', 'created_at',
    ];

    public static function record(?int $actorId, string $action, string $targetType, ?string $targetRef = null, array $meta = []): void
    {
        $model = new self();
        $ip = null;
        if (! is_cli()) {
            $ip = service('request')->getIPAddress();
        }
        $model->insert([
            'actor_user_id' => $actorId,
            'action'        => $action,
            'target_type'   => $targetType,
            'target_ref'    => $targetRef,
            'metadata_json' => empty($meta) ? null : json_encode($meta, JSON_UNESCAPED_UNICODE),
            'ip_address'    => $ip,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }
}
