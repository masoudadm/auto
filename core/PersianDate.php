<?php
/**
 * کلاس مدیریت تاریخ شمسی
 */
class PersianDate {
    
    /**
     * دریافت تاریخ امروز شمسی
     */
    public static function now($format = 'Y/m/d') {
        return self::format(time(), $format);
    }
    
    /**
     * دریافت تاریخ و زمان فعلی شمسی
     */
    public static function nowWithTime($format = 'Y/m/d H:i:s') {
        return self::format(time(), $format);
    }
    
    /**
     * فرمت کردن تاریخ شمسی
     */
    public static function format($timestamp = null, $format = 'Y/m/d H:i:s') {
        if ($timestamp === null) {
            $timestamp = time();
        }
        
        if (is_string($timestamp)) {
            $timestamp = strtotime($timestamp);
        }
        
        $date = getdate($timestamp);
        $persian = self::gregorianToPersian($date['year'], $date['mon'], $date['mday']);
        
        $replacements = [
            'Y' => $persian['year'],
            'y' => substr($persian['year'], -2),
            'm' => str_pad($persian['month'], 2, '0', STR_PAD_LEFT),
            'n' => $persian['month'],
            'd' => str_pad($persian['day'], 2, '0', STR_PAD_LEFT),
            'j' => $persian['day'],
            'H' => str_pad($date['hours'], 2, '0', STR_PAD_LEFT),
            'h' => str_pad($date['hours'] % 12 ?: 12, 2, '0', STR_PAD_LEFT),
            'i' => str_pad($date['minutes'], 2, '0', STR_PAD_LEFT),
            's' => str_pad($date['seconds'], 2, '0', STR_PAD_LEFT),
            'F' => self::getMonthName($persian['month']),
            'M' => mb_substr(self::getMonthName($persian['month']), 0, 3),
            'l' => self::getDayName($timestamp),
            'D' => mb_substr(self::getDayName($timestamp), 0, 2)
        ];
        
        return str_replace(array_keys($replacements), array_values($replacements), $format);
    }
    
    /**
     * تبدیل میلادی به شمسی
     */
    public static function gregorianToPersian($gYear, $gMonth, $gDay) {
        $gDaysInMonth = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        $jDaysInMonth = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29];
        
        $gy = $gYear - 1600;
        $gm = $gMonth - 1;
        $gd = $gDay - 1;
        
        $gDayNo = 365 * $gy + floor(($gy + 3) / 4) - floor(($gy + 99) / 100) + floor(($gy + 399) / 400);
        
        for ($i = 0; $i < $gm; ++$i) {
            $gDayNo += $gDaysInMonth[$i];
        }
        
        if ($gm > 1 && (($gy % 4 == 0 && $gy % 100 != 0) || ($gy % 400 == 0))) {
            $gDayNo++;
        }
        
        $gDayNo += $gd;
        $jDayNo = $gDayNo - 79;
        $jNp = floor($jDayNo / 12053);
        $jDayNo = $jDayNo % 12053;
        $jy = 979 + 33 * $jNp + 4 * floor($jDayNo / 1461);
        $jDayNo %= 1461;
        
        if ($jDayNo >= 366) {
            $jy += floor(($jDayNo - 1) / 365);
            $jDayNo = ($jDayNo - 1) % 365;
        }
        
        if ($jDayNo < 186) {
            $jm = 1 + floor($jDayNo / 31);
            $jd = 1 + ($jDayNo % 31);
        } else {
            $jm = 7 + floor(($jDayNo - 186) / 30);
            $jd = 1 + (($jDayNo - 186) % 30);
        }
        
        return [
            'year' => $jy,
            'month' => $jm,
            'day' => $jd
        ];
    }
    
    /**
     * تبدیل شمسی به میلادی
     */
    public static function persianToGregorian($jYear, $jMonth, $jDay) {
        $jDaysInMonth = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29];
        $gDaysInMonth = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        
        $jy = $jYear - 979;
        $jm = $jMonth - 1;
        $jd = $jDay - 1;
        
        $jDayNo = 365 * $jy + floor($jy / 33) * 8 + floor(($jy % 33 + 3) / 4);
        
        for ($i = 0; $i < $jm; ++$i) {
            $jDayNo += $jDaysInMonth[$i];
        }
        
        $jDayNo += $jd;
        $gDayNo = $jDayNo + 79;
        
        $gy = 1600 + 400 * floor($gDayNo / 146097);
        $gDayNo = $gDayNo % 146097;
        
        $leap = true;
        if ($gDayNo >= 36525) {
            $gDayNo--;
            $gy += 100 * floor($gDayNo / 36524);
            $gDayNo = $gDayNo % 36524;
            
            if ($gDayNo >= 365) {
                $gDayNo++;
            }
            $leap = false;
        }
        
        $gy += 4 * floor($gDayNo / 1461);
        $gDayNo %= 1461;
        
        if ($gDayNo >= 366) {
            $leap = false;
            $gDayNo--;
            $gy += floor($gDayNo / 365);
            $gDayNo = $gDayNo % 365;
        }
        
        $gm = 0;
        while ($gm < 12) {
            $v = $gDaysInMonth[$gm];
            if ($gm == 1 && $leap) {
                $v++;
            }
            if ($gDayNo < $v) {
                break;
            }
            $gDayNo -= $v;
            $gm++;
        }
        
        return [
            'year' => $gy,
            'month' => $gm + 1,
            'day' => $gDayNo + 1
        ];
    }
    
    /**
     * تبدیل تاریخ شمسی به Timestamp
     */
    public static function persianToTimestamp($persianDate) {
        if (is_string($persianDate)) {
            $parts = explode('/', $persianDate);
            if (count($parts) !== 3) {
                return false;
            }
            $year = (int)$parts[0];
            $month = (int)$parts[1];
            $day = (int)$parts[2];
        } elseif (is_array($persianDate)) {
            $year = $persianDate['year'];
            $month = $persianDate['month'];
            $day = $persianDate['day'];
        } else {
            return false;
        }
        
        $gregorian = self::persianToGregorian($year, $month, $day);
        return mktime(0, 0, 0, $gregorian['month'], $gregorian['day'], $gregorian['year']);
    }
    
    /**
     * نام ماه شمسی
     */
    public static function getMonthName($month) {
        $months = [
            1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد',
            4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور',
            7 => 'مهر', 8 => 'آبان', 9 => 'آذر',
            10 => 'دی', 11 => 'بهمن', 12 => 'اسفند'
        ];
        return $months[$month] ?? '';
    }
    
    /**
     * نام روز هفته
     */
    public static function getDayName($timestamp = null) {
        if ($timestamp === null) {
            $timestamp = time();
        }
        $days = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنج‌شنبه', 'جمعه', 'شنبه'];
        return $days[date('w', $timestamp)];
    }
    
    /**
     * محاسبه اختلاف دو تاریخ شمسی (به روز)
     */
    public static function diff($date1, $date2) {
        $timestamp1 = self::persianToTimestamp($date1);
        $timestamp2 = self::persianToTimestamp($date2);
        
        if ($timestamp1 === false || $timestamp2 === false) {
            return false;
        }
        
        $diff = abs($timestamp2 - $timestamp1);
        return floor($diff / (60 * 60 * 24));
    }
    
    /**
     * بررسی معتبر بودن تاریخ شمسی
     */
    public static function isValid($year, $month, $day) {
        if ($month < 1 || $month > 12) {
            return false;
        }
        
        if ($day < 1) {
            return false;
        }
        
        if ($month <= 6 && $day > 31) {
            return false;
        }
        
        if ($month > 6 && $month < 12 && $day > 30) {
            return false;
        }
        
        if ($month == 12 && $day > 29) {
            return false;
        }
        
        return true;
    }
}