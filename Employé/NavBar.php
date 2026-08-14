<?php
require_once __DIR__ . '/../config/weather_helpers.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$userName = 'Jean Didier';
$brazzavilleWeather = getWeatherWithCache('brazzaville', -4.2634, 15.2429);
?>

<nav class="dashboard-nav">
    <div class="nav-brand">
        <a href="index.php" class="brand" aria-label="DocHub">
            <img src="../images/favicon.png" alt="Logo DocHub" class="brand-icon" loading="lazy">
        </a>
    </div>

    <ul class="nav-links">
        <li>
            <a href="index.php" class="<?php echo $currentPage === 'index.php' ? 'active' : ''; ?>">
                Accueil
            </a>
        </li>
    </ul>

    <div class="nav-weather">
        <div class="weather-item">
            <span class="weather-city">Brazzaville</span>
            <div class="weather-info">
                <?php if ($brazzavilleWeather): ?>
                    <span class="weather-icon"><?php echo getWeatherSVG($brazzavilleWeather['weather_code']); ?></span>
                    <span class="weather-temp"><?php echo formatTemperature($brazzavilleWeather['temperature']); ?></span>
                <?php else: ?>
                    <span class="weather-icon"><?php echo getWeatherSVG(0); ?></span>
                    <span class="weather-temp">--°C</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="nav-user">
        <a href="../api/logout.php" class="logout-btn" title="Déconnexion">
    <svg viewBox="0 0 24 24" aria-hidden="true" width="20" height="20" fill="none">
        <!-- La porte ouverte -->
        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4" stroke="#ce1126" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        <!-- La flèche qui sort et la ligne du sol -->
        <path d="M16 17l5-5-5-5" stroke="#ce1126" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M21 12H9" stroke="#ce1126" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
</a>
    </div>
</nav>