<?php

declare(strict_types=1);

namespace Suqo\Tests\Unit;

use Suqo\Exception\SuqoConfigError;
use Suqo\Exception\ValidationError;
use Suqo\Model\SubSellerRegistration;
use Suqo\Params\RegisterSubSellerParams;
use Suqo\Params\ResubmitSubSellerKycParams;
use Suqo\Params\SubSellerCutParams;
use Suqo\Params\VerifySubSellerConsentParams;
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

        self::assertSame([SubSellerRegistration::CREATED, 'usr_8c1d2e3f4'], [$result->result, $result->subSeller?->id]);
    }

    public function testRegisterReturnsAConsentWhenTheEmailIsTaken(): void
    {
        $client = (new MockHttpClient())->pushJson(202, self::consent());

        $result = (new SubSellers($this->transport($client)))->register(self::registration());

        self::assertSame([SubSellerRegistration::CONSENT_REQUESTED, 'con_7f3a9b2c1'], [$result->result, $result->consentId]);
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

        self::assertSame('con_7f3a9b2c1', $consent->consentId);
    }

    public function testVerifyConsentPostsTheCodeAsJson(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        (new SubSellers($this->transport($client)))->verifyConsent('con_7f3a9b2c1', new VerifySubSellerConsentParams(code: '482913'));

        self::assertSame('{"code":"482913"}', $client->lastRequest()->body);
    }

    public function testVerifyConsentHitsItsRoute(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        (new SubSellers($this->transport($client)))->verifyConsent('con_7f3a9b2c1', new VerifySubSellerConsentParams(code: '482913'));

        self::assertStringEndsWith('/api/v1/sub-sellers/consent/con_7f3a9b2c1/verify/', $client->lastRequest()->url);
    }

    public function testVerifyConsentReturnsTheSubSeller(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        $sub = (new SubSellers($this->transport($client)))->verifyConsent('con_7f3a9b2c1', new VerifySubSellerConsentParams(code: '482913'));

        self::assertSame('usr_8c1d2e3f4', $sub->id);
    }

    public function testResubmitKycPatchesItsRoute(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        (new SubSellers($this->transport($client)))->resubmitKyc('usr_8c1d2e3f4', new ResubmitSubSellerKycParams(number: '123456789'));

        self::assertSame(
            ['PATCH', true],
            [$client->lastRequest()->method, str_ends_with($client->lastRequest()->url, '/api/v1/sub-sellers/usr_8c1d2e3f4/kyc/')],
        );
    }

    public function testResubmitKycSendsOnlyTheFieldsSet(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        (new SubSellers($this->transport($client)))->resubmitKyc('usr_8c1d2e3f4', new ResubmitSubSellerKycParams(number: '123456789'));

        self::assertSame(1, substr_count((string) $client->lastRequest()->body, 'Content-Disposition'));
    }

    public function testAQuoteInAFilenameCannotEndTheHeader(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());
        $params = new ResubmitSubSellerKycParams(registrationDocument: ['filename' => "a\"b\r\n.pdf", 'content' => 'x']);

        (new SubSellers($this->transport($client)))->resubmitKyc('usr_8c1d2e3f4', $params);

        self::assertStringContainsString('filename="a%22b.pdf"', (string) $client->lastRequest()->body);
    }

    public function testRegisterLeavesTheTaxDocumentOutWhenUnset(): void
    {
        $client = (new MockHttpClient())->pushJson(201, self::record());
        $params = new RegisterSubSellerParams(
            email: 'tea@example.com',
            legalBusinessName: 'Himalayan Tea Pvt. Ltd.',
            contactPersonName: 'Sita Sharma',
            businessAddress: 'Ilam, Koshi',
            registrationDocument: ['filename' => 'pan.pdf', 'content' => '%PDF-1.4 test'],
        );

        (new SubSellers($this->transport($client)))->register($params);

        self::assertStringNotContainsString('name="tax_document_type"', (string) $client->lastRequest()->body);
    }

    public function testRegisterReadsAnSplFileInfo(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'suqo') . '.png';
        file_put_contents($path, 'png-bytes');
        $client = (new MockHttpClient())->pushJson(201, self::record());
        $params = new RegisterSubSellerParams(
            email: 'tea@example.com',
            legalBusinessName: 'Himalayan Tea Pvt. Ltd.',
            contactPersonName: 'Sita Sharma',
            businessAddress: 'Ilam, Koshi',
            registrationDocument: new \SplFileInfo($path),
        );

        try {
            (new SubSellers($this->transport($client)))->register($params);
        } finally {
            unlink($path);
        }

        self::assertStringContainsString(
            'filename="' . basename($path) . "\"\r\nContent-Type: image/png\r\n\r\npng-bytes",
            (string) $client->lastRequest()->body,
        );
    }

    public function testAnUnreadableFileIsRefusedBeforeAnyRequest(): void
    {
        $client = new MockHttpClient();
        $params = new ResubmitSubSellerKycParams(registrationDocument: new \SplFileInfo('/nonexistent/suqo/pan.pdf'));

        try {
            (new SubSellers($this->transport($client)))->resubmitKyc('usr_8c1d2e3f4', $params);
            self::fail('Expected SuqoConfigError.');
        } catch (SuqoConfigError) {
            self::assertSame(0, $client->attempts());
        }
    }

    public function testAFileArrayWithoutAFilenameIsRefused(): void
    {
        $this->expectException(SuqoConfigError::class);

        (new SubSellers($this->transport(new MockHttpClient())))->resubmitKyc(
            'usr_8c1d2e3f4',
            // Deliberately malformed: this test checks the runtime refusal.
            // @phpstan-ignore argument.type
            new ResubmitSubSellerKycParams(registrationDocument: ['content' => 'x']),
        );
    }

    public function testAnEmptyResubmissionIsRefusedBeforeAnyRequest(): void
    {
        $this->expectException(SuqoConfigError::class);

        (new SubSellers($this->transport(new MockHttpClient())))->resubmitKyc('usr_8c1d2e3f4', new ResubmitSubSellerKycParams());
    }

    public function testEveryCallIsRefusedWhileActingAsASubSeller(): void
    {
        $http = new MockHttpClient();
        $shop = (new SuqoClient(apiKey: self::KEY, httpClient: $http))->withAccount('usr_8c1d2e3f4');

        try {
            $shop->subSellers->list();
            self::fail('Expected SuqoConfigError.');
        } catch (SuqoConfigError) {
            self::assertSame(0, $http->attempts());
        }
    }

    public function testRetrieveCutHitsItsRoute(): void
    {
        $client = (new MockHttpClient())->pushJson(200, ['cut_type' => 'percent', 'cut_value' => '2.50']);

        (new SubSellers($this->transport($client)))->retrieveCut('usr_8c1d2e3f4');

        self::assertSame(['GET', true], [$client->lastRequest()->method, str_ends_with($client->lastRequest()->url, '/api/v1/sub-sellers/usr_8c1d2e3f4/cut/')]);
    }

    public function testRetrieveCutDecodesBothFields(): void
    {
        $client = (new MockHttpClient())->pushJson(200, ['cut_type' => 'percent', 'cut_value' => '2.50']);

        $cut = (new SubSellers($this->transport($client)))->retrieveCut('usr_8c1d2e3f4');

        self::assertSame(['percent', '2.50'], [$cut->cutType, $cut->cutValue]);
    }

    public function testNoCutReadsAsTwoNulls(): void
    {
        $client = (new MockHttpClient())->pushJson(200, ['cut_type' => null, 'cut_value' => null]);

        $cut = (new SubSellers($this->transport($client)))->retrieveCut('usr_8c1d2e3f4');

        self::assertSame([null, null], [$cut->cutType, $cut->cutValue]);
    }

    public function testUpdateCutIsAPutToItsRoute(): void
    {
        $client = (new MockHttpClient())->pushJson(200, ['cut_type' => 'fixed', 'cut_value' => '10.00']);

        (new SubSellers($this->transport($client)))->updateCut('usr_8c1d2e3f4', new SubSellerCutParams('fixed', '10.00'));

        self::assertSame(['PUT', true], [$client->lastRequest()->method, str_ends_with($client->lastRequest()->url, '/api/v1/sub-sellers/usr_8c1d2e3f4/cut/')]);
    }

    public function testUpdateCutSendsBothFields(): void
    {
        $client = (new MockHttpClient())->pushJson(200, ['cut_type' => 'fixed', 'cut_value' => '10.00']);

        (new SubSellers($this->transport($client)))->updateCut('usr_8c1d2e3f4', new SubSellerCutParams('fixed', '10.00'));

        self::assertSame('{"cut_type":"fixed","cut_value":"10.00"}', $client->lastRequest()->body);
    }

    public function testClearingTheCutSendsTwoNulls(): void
    {
        $client = (new MockHttpClient())->pushJson(200, ['cut_type' => null, 'cut_value' => null]);

        (new SubSellers($this->transport($client)))->updateCut('usr_8c1d2e3f4', SubSellerCutParams::clear());

        self::assertSame('{"cut_type":null,"cut_value":null}', $client->lastRequest()->body);
    }

    public function testACutRefusedUnderNonFieldErrorsIsAValidationError(): void
    {
        $client = (new MockHttpClient())->pushJson(400, ['non_field_errors' => ['A percent cut_value must be at most 100.']]);

        try {
            (new SubSellers($this->transport($client)))->updateCut('usr_8c1d2e3f4', new SubSellerCutParams('percent', '150'));
            self::fail('Expected a ValidationError.');
        } catch (ValidationError $error) {
            self::assertSame(['A percent cut_value must be at most 100.'], $error->fieldErrors['non_field_errors'] ?? null);
        }
    }

    public function testCutCallsAreRefusedWhileActingAsASubSeller(): void
    {
        $http = new MockHttpClient();
        $shop = (new SuqoClient(apiKey: self::KEY, httpClient: $http))->withAccount('usr_8c1d2e3f4');

        try {
            $shop->subSellers->updateCut('usr_8c1d2e3f4', SubSellerCutParams::clear());
            self::fail('Expected SuqoConfigError.');
        } catch (SuqoConfigError) {
            self::assertSame(0, $http->attempts());
        }
    }

    public function testTheSubSellersResourceIsWiredOntoTheClient(): void
    {
        self::assertInstanceOf(SubSellers::class, (new SuqoClient(apiKey: self::KEY, httpClient: new MockHttpClient()))->subSellers);
    }

    private static function registration(): RegisterSubSellerParams
    {
        return new RegisterSubSellerParams(
            email: 'tea@example.com',
            legalBusinessName: 'Himalayan Tea Pvt. Ltd.',
            contactPersonName: 'Sita Sharma',
            businessAddress: 'Ilam, Koshi',
            registrationDocument: ['filename' => 'pan.pdf', 'content' => '%PDF-1.4 test'],
            taxDocumentType: 'pan',
            number: '123456789',
        );
    }

    /** @return array<string, mixed> */
    private static function consent(): array
    {
        return [
            'consent_id' => 'con_7f3a9b2c1',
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
