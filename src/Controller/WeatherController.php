<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Component\HttpFoundation\Request;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

final class WeatherController extends AbstractController
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private ParameterBagInterface $params
    ) {}

    #[Route('/api/weather', name: 'api_weather', methods: ['GET'])]
    public function getWeather(Request $request): JsonResponse
    {
        $city = $request->query->get('city');

        $apiKey = $this->params->get('api.super.key');


        if (empty($city)) {
            return $this->json(['message' => 'City parameter is required'], 400);
        }

        try {

            $response = $this->httpClient->request('GET', 'https://api.openweathermap.org/data/2.5/weather', [
                'query' => [
                    'q' => $city,
                    'appid' => $apiKey,
                    'units' => 'metric',
                ]
            ]);

            $statusCode = $response->getStatusCode();

            if ($statusCode === 404) {
                return $this->json(['message' => 'City not found', 'code'=>'404'], 404);
            }

            if ($statusCode !== 200) {
                return $this->json(['message' => 'Error fetching weather data'], 500);
            }

            $data = $response->toArray();

            $result = [
                'city' => $data['name'],
                'temperature' => round($data['main']['temp'], 1),
                'feels_like' => round($data['main']['feels_like'], 1),
                'humidity' => $data['main']['humidity'],
                'description' => $data['weather'][0]['description'],
            ];

            return $this->json($result);

        } catch (HttpExceptionInterface $e) {
            return $this->json(['message' => 'City not found'], 400);
        } catch (\Exception $e) {
            return $this->json(['message' => 'Internal server error'], 500);
        }
    }
}
