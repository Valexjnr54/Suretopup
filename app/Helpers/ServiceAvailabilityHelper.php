<?php

namespace App\Helpers;

use App\Models\ServiceAvailability;

class ServiceAvailabilityHelper
{
    const SERVICES = [
        'airtime',
        'data',
        'nin',
        'cac',
        'cable',
        'electricity',
        'betting',
        'card-print'
    ];

    /**
     * Check if a service is available
     */
    public static function isAvailable(string $serviceName): bool
    {
        return ServiceAvailability::isServiceAvailable($serviceName);
    }

    /**
     * Get all services with their availability
     */
    public static function getAll()
    {
        $services = [];
        
        foreach (self::SERVICES as $service) {
            $services[$service] = self::isAvailable($service);
        }

        return $services;
    }

    /**
     * Get only available services
     */
    public static function getAvailable()
    {
        $available = [];
        
        foreach (self::SERVICES as $service) {
            if (self::isAvailable($service)) {
                $available[] = $service;
            }
        }

        return $available;
    }

    /**
     * Get only unavailable services
     */
    public static function getUnavailable()
    {
        $unavailable = [];
        
        foreach (self::SERVICES as $service) {
            if (!self::isAvailable($service)) {
                $unavailable[] = $service;
            }
        }

        return $unavailable;
    }

    /**
     * Enable a service
     */
    public static function enable(string $serviceName): bool
    {
        return ServiceAvailability::enableService($serviceName);
    }

    /**
     * Disable a service
     */
    public static function disable(string $serviceName): bool
    {
        return ServiceAvailability::disableService($serviceName);
    }
}
