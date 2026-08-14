<?php

function getWeather($latitude, $longitude)
{
    $url = "https://api.weatherapi.com/v1/current.json?key=a5b497a3d2b04baaaa673557260808&q={$latitude},{$longitude}";
    
    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if ($response === false || $httpCode !== 200) {
        curl_close($ch);
        return null;
    }

    curl_close($ch);

    $data = json_decode($response, true);

    if (isset($data['current'])) {
        return [
            'temperature'  => $data['current']['temp_c'],
            'humidity'     => $data['current']['humidity'],
            'feels_like'   => $data['current']['feelslike_c'],
            'wind_speed'   => $data['current']['wind_kph'],
            'weather_code' => $data['current']['condition']['code'],
            'condition'    => $data['current']['condition']['text'],
            'timezone'     => $data['location']['tz_id'] ?? 'Africa/Brazzaville'
        ];
    }

    return null;
}

function getWeatherWttr($latitude, $longitude)
{
    $url = "https://wttr.in/{$latitude},{$longitude}?format=j1";
    
    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if ($response === false || $httpCode !== 200) {
        curl_close($ch);
        return null;
    }

    curl_close($ch);

    $data = json_decode($response, true);

    if (isset($data['current_condition'][0])) {
        $current = $data['current_condition'][0];
        return [
            'temperature'  => (float)$current['temp_C'],
            'humidity'     => (int)$current['humidity'],
            'feels_like'   => (float)$current['FeelsLikeC'],
            'wind_speed'   => (float)$current['wind_kph'],
            'weather_code' => $current['weatherCode'] ?? 0,
            'condition'    => $current['weatherDesc'][0]['value'] ?? '',
            'timezone'     => 'Africa/Brazzaville'
        ];
    }

    return null;
}

function getWeatherWithCache($city, $latitude, $longitude)
{
    $cacheFile = sys_get_temp_dir() . "/weather_{$city}.json";
    $cacheTime = 900; // 15 minutes

    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheTime)) {
        $cachedData = json_decode(file_get_contents($cacheFile), true);
        if ($cachedData) {
            return $cachedData;
        }
    }

    $weather = getWeather($latitude, $longitude);
    
    if (!$weather) {
        $weather = getWeatherWttr($latitude, $longitude);
    }

    if ($weather) {
        file_put_contents($cacheFile, json_encode($weather));
    }

    return $weather;
}

function getWeatherSVG($code)
{
    $icons = [
        1000 => 'sun',
        1003 => 'cloud-sun',
        1006 => 'cloud',
        1009 => 'cloud',
        1030 => 'fog',
        1063 => 'drizzle',
        1066 => 'snow',
        1087 => 'storm',
        1114 => 'snow',
        1117 => 'snow',
        1135 => 'fog',
        1147 => 'fog',
        1150 => 'drizzle',
        1153 => 'drizzle',
        1168 => 'drizzle',
        1171 => 'drizzle',
        1180 => 'rain',
        1183 => 'rain',
        1186 => 'rain',
        1189 => 'rain',
        1192 => 'rain',
        1195 => 'rain',
        1198 => 'rain',
        1201 => 'rain',
        1204 => 'snow',
        1207 => 'snow',
        1210 => 'snow',
        1213 => 'snow',
        1216 => 'snow',
        1219 => 'snow',
        1222 => 'snow',
        1225 => 'snow',
        1237 => 'snow',
        1240 => 'rain',
        1243 => 'rain',
        1246 => 'storm',
        1249 => 'snow',
        1252 => 'snow',
        1255 => 'snow',
        1258 => 'snow',
        1261 => 'snow',
        1264 => 'snow',
        1273 => 'storm',
        1276 => 'storm',
        1279 => 'storm',
        1282 => 'storm',
        0  => 'sun', 
        1  => 'sun', 
        2  => 'cloud-sun', 
        3  => 'cloud',
        45 => 'fog', 
        48 => 'fog',
        51 => 'drizzle', 
        53 => 'drizzle', 
        55 => 'drizzle',
        56 => 'drizzle', 
        57 => 'drizzle',
        61 => 'rain', 
        63 => 'rain', 
        65 => 'rain',
        66 => 'rain', 
        67 => 'rain',
        71 => 'snow', 
        73 => 'snow', 
        75 => 'snow', 
        77 => 'snow',
        80 => 'rain', 
        81 => 'rain', 
        82 => 'storm',
        85 => 'snow', 
        86 => 'snow',
        95 => 'storm', 
        96 => 'storm', 
        99 => 'storm'
    ];

    $iconName = $icons[$code] ?? 'sun';

    $svgs = [
        'sun'       => '<svg viewBox="0 0 24 24" width="20" height="20"><circle cx="12" cy="12" r="5" stroke="currentColor" stroke-width="1.5"/><path d="M12 1v2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M12 21v2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M4.22 4.22l1.42 1.42" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M18.36 18.36l1.42 1.42" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M1 12h2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M21 12h2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M4.22 19.78l1.42-1.42" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M18.36 5.64l1.42-1.42" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'cloud-sun' => '<svg viewBox="0 0 24 24" width="20" height="20"><circle cx="9" cy="9" r="3" stroke="currentColor" stroke-width="1.5"/><path d="M9 1v2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M9 17v2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M3.22 3.22l1.42 1.42" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M13.36 13.36l1.42 1.42" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M1 9h2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M14 9h2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M3.22 14.78l1.42-1.42" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M14 16a4 4 0 110 8H6a4 4 0 110-8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'cloud'     => '<svg viewBox="0 0 24 24" width="20" height="20"><path d="M17 16a4 4 0 110 8H7a4 4 0 110-8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M9 14a5 5 0 119 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'fog'       => '<svg viewBox="0 0 24 24" width="20" height="20"><path d="M6 6h12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M4 10h16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M6 14h12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M4 18h16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'drizzle'   => '<svg viewBox="0 0 24 24" width="20" height="20"><path d="M17 10a4 4 0 110 8H7a4 4 0 110-8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M9 14a5 5 0 119 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M10 18v2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M14 18v2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M12 20v2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'rain'      => '<svg viewBox="0 0 24 24" width="20" height="20"><path d="M17 10a4 4 0 110 8H7a4 4 0 110-8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M9 14a5 5 0 119 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M10 18v4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M14 18v4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'snow'      => '<svg viewBox="0 0 24 24" width="20" height="20"><path d="M17 10a4 4 0 110 8H7a4 4 0 110-8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M9 14a5 5 0 119 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M12 18v-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M10 20l2-2 2 2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M10 16l2 2 2-2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'storm'     => '<svg viewBox="0 0 24 24" width="20" height="20"><path d="M17 10a4 4 0 110 8H7a4 4 0 110-8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M9 14a5 5 0 119 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M12 16l-4 6h5l-3 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'default'   => '<svg viewBox="0 0 24 24" width="20" height="20"><circle cx="12" cy="12" r="5" stroke="currentColor" stroke-width="1.5"/><path d="M12 1v2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M12 21v2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M4.22 4.22l1.42 1.42" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M18.36 18.36l1.42 1.42" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M1 12h2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M21 12h2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M4.22 19.78l1.42-1.42" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M18.36 5.64l1.42-1.42" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>'
    ];

    return $svgs[$iconName] ?? $svgs['default'];
}

function formatTemperature($temp)
{
    if ($temp === null) {
        return '--°C';
    }
    return round($temp) . '°C';
}