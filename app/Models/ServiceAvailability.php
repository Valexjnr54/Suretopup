<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ServiceAvailability extends Model
{
    use HasFactory;

    protected $table = 'service_availability';

    protected $fillable = [
        'service_name',
        'is_available',
        'description'
    ];

    protected $casts = [
        'is_available' => 'boolean',
    ];

    /**
     * Check if a specific service is available
     */
    public static function isServiceAvailable(string $serviceName): bool
    {
        $service = self::where('service_name', strtolower($serviceName))->first();
        
        if (!$service) {
            // If service not found, create it as available by default
            return true;
        }

        return $service->is_available;
    }

    /**
     * Get all services with their availability status
     */
    public static function getAllServices()
    {
        return self::all()->pluck('is_available', 'service_name');
    }

    /**
     * Enable a service
     */
    public static function enableService(string $serviceName): bool
    {
        $service = self::where('service_name', strtolower($serviceName))->first();
        
        if ($service) {
            $service->update(['is_available' => true]);
            return true;
        }

        return self::create([
            'service_name' => strtolower($serviceName),
            'is_available' => true
        ]) ? true : false;
    }

    /**
     * Disable a service
     */
    public static function disableService(string $serviceName): bool
    {
        $service = self::where('service_name', strtolower($serviceName))->first();
        
        if ($service) {
            $service->update(['is_available' => false]);
            return true;
        }

        return self::create([
            'service_name' => strtolower($serviceName),
            'is_available' => false
        ]) ? true : false;
    }
}
