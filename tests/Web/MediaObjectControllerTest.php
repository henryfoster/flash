<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Entity\MediaObject;
use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Zenstruck\Browser\Test\HasBrowser;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;
use function copy;
use function sys_get_temp_dir;
use function tempnam;

class MediaObjectControllerTest extends WebTestCase
{
    use HasBrowser;
    use Factories;
    use ResetDatabase;

    public function testUploadImage(): void
    {
        $client = static::createClient();
        $user = UserFactory::createOne();
        $originalFilePath = __DIR__.'/../fixtures/photo.png';
        $tempFilePath = tempnam(sys_get_temp_dir(), 'test_upload');
        copy($originalFilePath, $tempFilePath);

        $uploadedFile = new UploadedFile(
            $tempFilePath,
            'photo.png',
            'image/png',
            null,
            true
        );
        $client->loginUser($user->_real());
        $crawler = $client->request('POST', '/media-object-upload', [], [
            'file' => $uploadedFile
        ]);
        $this->assertResponseIsSuccessful();
    }

    public function testUploadNoImage(): void
    {

        $user = UserFactory::createOne();
        $this->browser()
            ->actingAs($user)
            ->post('/media-object-upload')
            ->assertJson()
            ->assertStatus(400)
            ->assertJsonMatches('error', 'No file uploaded')
        ;
    }

    public function testDownloadUploadedImage(): void
    {

        $user = UserFactory::createOne();
        $originalFilePath = __DIR__.'/../fixtures/photo.png';
        $tempFilePath = tempnam(sys_get_temp_dir(), 'test_upload');
        copy($originalFilePath, $tempFilePath);

        $uploadedFile = new UploadedFile(
            $tempFilePath,
            'photo.png',
            'image/png',
            null,
            true
        );

        $responseJson = $this->browser()
            ->actingAs($user)
            ->post('/media-object-upload', [
                'files' => [
                    'file' => $uploadedFile
                ],
            ])
            ->assertSuccessful()
            ->assertJson()
            ->json()->decoded();

        $this->assertArrayHasKey('id', $responseJson);
        $this->assertArrayHasKey('link', $responseJson);

        $this->browser()
            ->actingAs($user)
            ->get('/media-object-download/'.$responseJson['id'])
            ->assertSuccessful()
            ->assertContentType('png');
    }

    public function testPathTraversalVulnerability(): void
    {
        $user = UserFactory::createOne();

        $mediaObject = new MediaObject($user->_real());
        $mediaObject->setFilePath('../../../etc/passwd');

        $em = static::getContainer()->get('doctrine')->getManager();
        $em->persist($mediaObject);
        $em->flush();

        $response = $this->browser()
            ->actingAs($user)
            ->get('/media-object-download/' . $mediaObject->getId())
            ->client()->getResponse();

        $this->assertTrue($response->isNotFound());
    }

}
