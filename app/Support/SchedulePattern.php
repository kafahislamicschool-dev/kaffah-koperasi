<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Satu-satunya tempat pola hari layanan didefinisikan.
 *
 * Pola katering dan driver SENGAJA berbeda:
 *  - Katering  : Senin–Kamis (Jumat bekal, tidak dimasak harian)
 *  - Transport : Senin–Jumat
 *
 * Perbedaan ini bukan bug dan tidak boleh diseragamkan. Karena itu kode
 * kalender akademik DILARANG menulis ulang pola hari; semuanya membaca dari
 * sini supaya saat pola berubah, generator jadwal dan kalender ikut bergerak
 * bersama.
 */
class SchedulePattern
{
    /** Hari layanan katering (Carbon dayOfWeek: 1=Senin ... 7=Minggu). */
    public const KATERING_DAYS = [Carbon::MONDAY, Carbon::TUESDAY, Carbon::WEDNESDAY, Carbon::THURSDAY];

    /** Hari layanan armada jemputan. */
    public const TRANSPORT_DAYS = [Carbon::MONDAY, Carbon::TUESDAY, Carbon::WEDNESDAY, Carbon::THURSDAY, Carbon::FRIDAY];

    public static function servesCatering(Carbon $date): bool
    {
        return in_array($date->dayOfWeek, self::KATERING_DAYS, true);
    }

    public static function servesTransport(Carbon $date): bool
    {
        return in_array($date->dayOfWeek, self::TRANSPORT_DAYS, true);
    }

    /** Nama hari Indonesia, untuk pesan yang dibaca admin. */
    public static function dayName(Carbon $date): string
    {
        return $date->locale('id')->translatedFormat('l');
    }

    /**
     * Ringkasan pola dalam bahasa manusia, mis. "Senin–Kamis".
     * Dipakai di pesan warning agar admin tahu kenapa tidak ada jadwal.
     */
    public static function describe(array $days): string
    {
        $names = array_map(
            fn ($d) => Carbon::create(2024, 1, 1)->addDays($d - 1)->locale('id')->translatedFormat('l'),
            $days
        );

        return implode(', ', $names);
    }
}
