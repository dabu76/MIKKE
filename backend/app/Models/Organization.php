<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name'])]
class Organization extends Model
{
    /** 管理者のロール。いまは全操作ができる owner だけ。増やすときは権限の違いを先に決める。 */
    public const ROLE_OWNER = 'owner';
}
