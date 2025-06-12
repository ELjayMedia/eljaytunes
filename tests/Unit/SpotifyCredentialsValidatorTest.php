<?php

namespace Tests\Unit;

use App\Services\Settings\Validators\SpotifyCredentialsValidator;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Tests\TestCase;

class SpotifyCredentialsValidatorTest extends TestCase
{
    public function testInvalidSpotifyIdMessage()
    {
        $validator = new class extends SpotifyCredentialsValidator {
            public function authorize(array $options = []): void
            {
                $psr = new PsrResponse(
                    400,
                    ['Content-Type' => 'application/json'],
                    json_encode([
                        'error' => 'invalid_client',
                        'error_description' => 'Invalid client',
                    ])
                );

                $response = new Response($psr);

                throw new RequestException($response);
            }
        };

        $result = $validator->fails([
            'spotify_id' => 'foo',
            'spotify_secret' => 'bar',
        ]);

        $this->assertSame([
            'server.spotify_id' => 'This Spotify ID is not valid.',
        ], $result);
    }
}

