<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EdataProjectFile extends Model
{
    protected $table = 'edata_project_files';

    protected $guarded = ['id'];

    public function uploader()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
