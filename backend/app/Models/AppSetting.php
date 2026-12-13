<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    public const DEFAULTS = [
        'nama_app' => 'Laundry Management System',
        'versi_app' => '1.0.0',
        'logo_path' => null,
        'nomor_laundry' => '081217931918',
        'alamat' => null,
        'google_maps_url' => null,
    ];

    protected $table = 'app_settings';

    protected $primaryKey = 'id_setting';

    protected $fillable = [
        'nama_app',
        'versi_app',
        'logo_path',
        'nomor_laundry',
        'alamat',
        'google_maps_url',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [];
    }
}
