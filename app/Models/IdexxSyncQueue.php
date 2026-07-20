<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IdexxSyncQueue extends Model
{
    protected $table = 'idexx_sync_queue';

    protected $fillable = [
        'record_type', 'record_id', 'status', 'payload', 'synced_at',
    ];
}
