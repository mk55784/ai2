<?php

namespace App\Controller;

use App\Entity\Measurement;
use App\Service\WeatherUtil;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

class WeatherApiController extends AbstractController
{
    #[Route('/api/v1/weather', name: 'app_weather_api', methods: ['GET'])]
    public function index(
        #[MapQueryParameter('city')] string $city,
        #[MapQueryParameter('country')] string $country,
        WeatherUtil $util,
        #[MapQueryParameter('format')] string $format = 'json',
        #[MapQueryParameter('twig')] bool $twig = false
    ): Response {
        $measurements = $util->getWeatherForCountryAndCity($country, $city);
        if ($twig) {
            $template = $format === 'csv' ? 'weather_api/index.csv.twig' : 'weather_api/index.json.twig';
            $contentType = $format === 'csv' ? 'text/csv' : 'application/json';
            return $this->render($template, [
                'city' => $city,
                'country' => $country,
                'measurements' => $measurements,
            ], new Response('', 200, ['Content-Type' => $contentType]));}
        if ($format === 'csv') {
            $csvData = "city,country,date,celsius,fahrenheit\n";
            foreach ($measurements as $m) {
                $csvData .= sprintf(
                    "%s,%s,%s,%s,%s\n",
                    $city,
                    $country,
                    $m->getDate()->format('Y-m-d'),
                    $m->getCelsius(),
                    $m->getFahrenheit());}
            return new Response($csvData, 200, [
                'Content-Type' => 'text/csv']);}
        return $this->json([
            'city' => $city,
            'country' => $country,
            'measurements' => array_map(fn(Measurement $m) => [
                'date' => $m->getDate()->format('Y-m-d'),
                'celsius' => $m->getCelsius(),
                'fahrenheit' => $m->getFahrenheit(),
            ], $measurements),
        ]);
    }
}
