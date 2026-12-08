<?php

declare(strict_types=1);

namespace Suqo\Tests\Unit;

use Suqo\Model\SubSeller;
use Suqo\Model\SubSellerConsent;
use Suqo\Params\SubSellerKycParams;
use Suqo\Params\SubSellerRegistrationParams;
use Suqo\Params\Upload;
use Suqo\Resource\SubSellers;
use Suqo\SuqoClient;
use Suqo\Tests\Support\MockHttpClient;
use Suqo\Tests\Support\TransportTestCase;

/**
 * Sub-sellers — `list`, `autoPaging`, `register`, `requestConsent`,
 * `verifyConsent`, `resubmitKyc`.
 */
final class SubSellersTest extends TransportTestCase
{
    public function testListDecodesThePage(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::page([self::record()]));

        $page = (new SubSellers($this->transport($client)))->list();

        self::assertSame(['usr_8c1d2e3f4', 'Himalayan Tea Pvt. Ltd.'], [$page->results[0]->id, $page->results[0]->legalBusinessName]);
    }

    public function testListHitsItsRouteWithThePageQuery(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::page([]));

        (new SubSellers($this->transport($client)))->list(pageSize: 100);

        self::assertStringContainsString('/api/v1/sub-sellers/?page_size=100', $client->lastRequest()->url);
    }

    public function testDecodesTheNestedKyc(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::page([self::record()]));

        $kyc = (new SubSellers($this->transport($client)))->list()->results[0]->kyc;

        self::assertSame(['KYC_RE_VERIFICATION', 'PAN document is unreadable.'], [$kyc?->status, $kyc?->rejectionReason]);
    }

    public function testAMissingKycReadsAsNull(): void
    {
        $record = self::record();
        unset($record['kyc']);
        $client = (new MockHttpClient())->pushJson(200, self::page([$record]));

        self::assertNull((new SubSellers($this->transport($client)))->list()->results[0]->kyc);
    }

    public function testAutoPagingYieldsEveryRecord(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::page([self::record(), self::record()]));

        self::assertCount(2, iterator_to_array((new SubSellers($this->transport($client)))->autoPaging(), false));
    }

    public function testRegisterPostsMultipartToTheRegistrationRoute(): void
    {
        $client = (new MockHttpClient())->pushJson(201, self::record());

        (new SubSellers($this->transport($client)))->register(self::registration());

        self::assertSame(['POST', 'multipart/form-data'], [
            $client->lastRequest()->method,
            strtok($client->lastRequest()->headers['Content-Type'], ';'),
        ]);
    }

    public function testRegisterHitsItsRoute(): void
    {
        $client = (new MockHttpClient())->pushJson(201, self::record());

        (new SubSellers($this->transport($client)))->register(self::registration());

        self::assertStringEndsWith('/api/v1/sub-sellers/registration/', $client->lastRequest()->url);
    }

    public function testRegisterSendsTextFieldsUnderWireNames(): void
    {
        $client = (new MockHttpClient())->pushJson(201, self::record());

        (new SubSellers($this->transport($client)))->register(self::registration());

        self::assertStringContainsString(
            "Content-Disposition: form-data; name=\"legal_business_name\"\r\n\r\nHimalayan Tea Pvt. Ltd.\r\n",
            (string) $client->lastRequest()->body,
        );
    }

    public function testRegisterSendsTheDocumentAsAFile(): void
    {
        $client = (new MockHttpClient())->pushJson(201, self::record());

        (new SubSellers($this->transport($client)))->register(self::registration());

        self::assertStringContainsString(
            "name=\"registration_document\"; filename=\"pan.pdf\"\r\nContent-Type: application/pdf\r\n\r\n%PDF-1.4",
            (string) $client->lastRequest()->body,
        );
    }

    public function testRegisterLeavesUnsetOptionalFieldsOut(): void
    {
        $client = (new MockHttpClient())->pushJson(201, self::record());

        (new SubSellers($this->transport($client)))->register(self::registration());

        self::assertStringNotContainsString('name="business_logo"', (string) $client->lastRequest()->body);
    }

    public function testTheBodyClosesWithTheBoundaryNamedInTheHeader(): void
    {
        $client = (new MockHttpClient())->pushJson(201, self::record());

        (new SubSellers($this->transport($client)))->register(self::registration());

        $boundary = substr($client->lastRequest()->headers['Content-Type'], strlen('multipart/form-data; boundary='));
        self::assertStringEndsWith('--' . $boundary . "--\r\n", (string) $client->lastRequest()->body);
    }

    public function testRegisterReturnsTheNewSubSeller(): void
    {
        $client = (new MockHttpClient())->pushJson(201, self::record());

        $result = (new SubSellers($this->transport($client)))->register(self::registration());

        self::assertInstanceOf(SubSeller::class, $result);
    }

    public function testRegisterReturnsAConsentWhenTheEmailIsTaken(): void
    {
        $client = (new MockHttpClient())->pushJson(202, self::consent());

        $result = (new SubSellers($this->transport($client)))->register(self::registration());

        self::assertInstanceOf(SubSellerConsent::class, $result);
    }

    public function testRequestConsentSendsOnlyTheEmail(): void
    {
        $client = (new MockHttpClient())->pushJson(202, self::consent());

        (new SubSellers($this->transport($client)))->requestConsent('tea@example.com');

        self::assertSame(1, substr_count((string) $client->lastRequest()->body, 'Content-Disposition'));
    }

    public function testRequestConsentDecodesTheConsentId(): void
    {
        $client = (new MockHttpClient())->pushJson(202, self::consent());

        $consent = (new SubSellers($this->transport($client)))->requestConsent('tea@example.com');

        self::assertSame('csn_7f3a9b2c1', $consent->consentId);
    }

    public function testVerifyConsentPostsTheCodeAsJson(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        (new SubSellers($this->transport($client)))->verifyConsent('csn_7f3a9b2c1', '482913');

        self::assertSame('{"code":"482913"}', $client->lastRequest()->body);
    }

    public function testVerifyConsentHitsItsRoute(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        (new SubSellers($this->transport($client)))->verifyConsent('csn_7f3a9b2c1', '482913');

        self::assertStringEndsWith('/api/v1/sub-sellers/consent/csn_7f3a9b2c1/verify/', $client->lastRequest()->url);
    }

    public function testVerifyConsentReturnsTheSubSeller(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        $sub = (new SubSellers($this->transport($client)))->verifyConsent('csn_7f3a9b2c1', '482913');

        self::assertSame('usr_8c1d2e3f4', $sub->id);
    }

    public function testResubmitKycPatchesItsRoute(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        (new SubSellers($this->transport($client)))->resubmitKyc('usr_8c1d2e3f4', new SubSellerKycParams(number: '123456789'));

        self::assertSame(
            ['PATCH', true],
            [$client->lastRequest()->method, str_ends_with($client->lastRequest()->url, '/api/v1/sub-sellers/usr_8c1d2e3f4/kyc/')],
        );
    }

    public function testResubmitKycSendsOnlyTheFieldsSet(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        (new SubSellers($this->transport($client)))->resubmitKyc('usr_8c1d2e3f4', new SubSellerKycParams(number: '123456789'));

        self::assertSame(1, substr_count((string) $client->lastRequest()->body, 'Content-Disposition'));
    }

    public function testAQuoteInAFilenameCannotEndTheHeader(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());
        $params = new SubSellerKycParams(registrationDocument: Upload::fromString('x', "a\"b\r\n.pdf"));

        (new SubSellers($this->transport($client)))->resubmitKyc('usr_8c1d2e3f4', $params);

        self::assertStringContainsString('filename="a%22b.pdf"', (string) $client->lastRequest()->body);
    }

    public function testTheSubSellersResourceIsWiredOntoTheClient(): void
    {
        self::assertInstanceOf(SubSellers::class, (new SuqoClient(apiKey: self::KEY, httpClient: new MockHttpClient()))->subSellers);
    }

    private static function registration(): SubSellerRegistrationParams
    {
        return new SubSellerRegistrationParams(
            email: 'tea@example.com',
            legalBusinessName: 'Himalayan Tea Pvt. Ltd.',
            contactPersonName: 'Sita Sharma',
            businessAddress: 'Ilam, Koshi',
            taxDocumentType: 'pan',
            number: '123456789',
            registrationDocument: Upload::fromString('%PDF-1.4 test', 'pan.pdf'),
        );
    }

    /** @return array<string, mixed> */
    private static function consent(): array
    {
        return [
            'consent_id' => 'csn_7f3a9b2c1',
            'detail' => 'If this email belongs to a SUQO business, a verification code was sent to its registered email.',
        ];
    }

    /**
     * @param  list<array<string, mixed>> $results
     * @return array<string, mixed>
     */
    private static function page(array $results): array
    {
        return ['count' => count($results), 'next' => null, 'previous' => null, 'results' => $results];
    }

    /** @return array<string, mixed> */
    private static function record(): array
    {
        return [
            'id' => 'usr_8c1d2e3f4',
            'email' => 'tea@example.com',
            'legal_business_name' => 'Himalayan Tea Pvt. Ltd.',
            'kyc' => [
                'status' => 'KYC_RE_VERIFICATION',
                'rejection_reason' => 'PAN document is unreadable.',
                'resubmitted_at' => null,
                'verified_at' => null,
            ],
            'created_at' => '2026-07-03T10:15:00Z',
        ];
    }
}
