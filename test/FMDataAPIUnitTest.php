<?php
/**
 * Created by PhpStorm.
 * User: msyk
 * Date: 2018/07/29
 * Time: 2:02
 */

namespace INTERMediator\FileMakerServer\RESTAPI;

use \PHPUnit\Framework\TestCase;
use Exception;

class FMDataAPIUnitTest extends TestCase
{
    private $fmdataapi;

    public function setUp(): void
    {
        $this->fmdataapi = new FMDataAPI("TestDB", "web", null,
            "localhost", "443", "https", null, true);
    }

    public function test_initializeObjects()
    {
        $this->assertNotNull($this->fmdataapi, 'FMDataAPI class must be instanticate.');
        $this->assertEquals($this->fmdataapi->errorCode(), -1, 'It must be no error before calling.');
        $this->assertEquals($this->fmdataapi->errorMessage(), "", 'It must be no error before calling.');
        $this->assertEquals($this->fmdataapi->httpStatus(), 0, 'It must be no status before calling.');
    }

    public function test_Query()
    {
        $result = $this->fmdataapi->person_layout->query();
        $this->assertNotNull($result, 'Returned something.');
        $this->assertEquals($result->count(), 3, 'Checking the record number.');
        $this->assertEquals($result->getTargetTable(), 'person_to', 'Checking the table occurrence name.');
        $this->assertEquals($result->getTotalCount(), 3, 'Checking the total record number.');
        $this->assertEquals($result->getFoundCount(), 3, 'Checking the found record number.');
        $this->assertEquals($result->getReturnedCount(), 3, 'Checking the returned record number.');
        $this->assertEquals($result->getPortalNames(), ['Contact', 'History'], 'The query result returns portal names.');

        $counter = 0;
        foreach ($result as $record) {
            $contacts = $record->Contact;
            if ($counter === 0) {
                $this->assertEquals($record->id, 1, 'Field value has to match with defined value.');
                $this->assertEquals($record->name, 'Masayuki Nii', 'Field value has to match with defined value.');
                $this->assertEquals($record->mail, 'msyk@msyk.net', 'Field value has to match with defined value.');

                $this->assertEquals($record->getModId(), 6, 'It has ModID.');
                $this->assertEquals($record->getRecordId(), 1, 'It has RecordID.');
                $pcounter = 0;
                $this->assertEquals($contacts->count(), 3, 'Checking the record number.');
                $this->assertEquals($contacts->getTargetTable(), 'contact_to', 'Checking the table occurrence name.');
                $this->assertNull($contacts->getTotalCount(), 'Checking NULL as the total record number.');
                $this->assertEquals($contacts->getFoundCount(), 3, 'Checking the found record number.');
                $this->assertEquals($contacts->getReturnedCount(), 3, 'Checking the returned record number.');

                foreach ($contacts as $item) {
                    $item->setPortalName("contact_to");
                    if ($pcounter === 0) {
                        $this->assertEquals($item->field("datetime"), '12/01/2009 15:23:00', 'Portal field value has to match with defined value.');
                    } else if ($pcounter === 1) {
                        $this->assertEquals($item->field("datetime"), '12/02/2009 15:23:00', 'Portal field value has to match with defined value.');
                    } else if ($pcounter === 2) {
                        $this->assertEquals($item->field("datetime"), '12/03/2009 15:23:00', 'Portal field value has to match with defined value.');
                    }
                    $pcounter += 1;
                }
                $this->assertEquals($pcounter, 3, 'Cheking the record number in portal.');
            } else if ($counter === 1) {
                $this->assertEquals($record->id, 2, '');
                $this->assertEquals($record->name, 'Someone', 'Field value has to match with defined value.');
                $this->assertEquals($record->mail, 'msyk@msyk.net', 'Field value has to match with defined value.');
                $pcounter = 0;
                $this->assertEquals($contacts->count(), 2, 'Checking the record number.');
                foreach ($contacts as $item) {
                    if ($pcounter === 0) {
                        $this->assertEquals($item->field("datetime", "contact_to"), '12/04/2009 15:23:00', 'Portal field value has to match with defined value.');
                    } else if ($pcounter === 1) {
                        $this->assertEquals($item->field("datetime", "contact_to"), '12/01/2009 15:23:00', 'Portal field value has to match with defined value.');
                    }
                    $pcounter += 1;
                }
                $this->assertEquals($pcounter, 2, 'Cheking the record number in portal.');
            } else if ($counter === 2) {
                $this->assertEquals($record->id, 3, 'Field value has to match with defined value.');
                $this->assertEquals($record->name, 'Anyone', 'Field value has to match with defined value.');
                $this->assertEquals($record->mail, 'msyk@msyk.net', 'Field value has to match with defined value.');
                $pcounter = 0;
                $this->assertEquals($contacts->count(), 2, 'Checking the record number.');
                foreach ($contacts as $item) {
                    if ($pcounter === 0) {
                        $this->assertEquals($item->field("datetime", "contact_to"), '12/02/2009 15:23:00', 'Portal field value has to match with defined value.');
                    } else if ($pcounter === 1) {
                        $this->assertEquals($item->field("datetime", "contact_to"), '12/03/2009 15:23:00', 'Portal field value has to match with defined value.');
                    }
                    $pcounter += 1;
                }
                $this->assertEquals($pcounter, 2, 'Cheking the record number in portal.');

                $recId = $record->getRecordId();
                $this->assertEquals($recId, 333, 'The record id of last record must be 333.');
            }
            $counter += 1;
        }
    }

    public function test_ErrorQuery()
    {
        $fm = new FMDataAPI("TestDB", "web", null, "localserver123",
            "443", "https", null, true);
        try {
            $fm->person_layout->query();    // Host name is DNS unaware.
            $this->fail('An exception should be thrown on login failure.');
        } catch (Exception $e) {
            $this->assertStringContainsString('Failed to login', $e->getMessage());
        }
        $this->assertEquals($fm->httpStatus(), 0, 'Returns 0 for http status.');
        $this->assertEquals($fm->errorCode(), -1, 'The error code has to be -1.');
//        $this->assertEquals($fm->curlErrorCode(), 6, 'The error code has to be 6.');
    }

    public function test_SingleRecord()
    {
        $result = $this->fmdataapi->person_layout->query();
        $record = $result->getFirstRecord();
        $this->assertEquals($record->id, 1, 'Field value has to match with defined value.');
        $this->assertEquals($record->name, 'Masayuki Nii', 'Field value has to match with defined value.');
        $this->assertEquals($record->mail, 'msyk@msyk.net', 'Field value has to match with defined value.');
        $pcounter = 0;
        $contacts = $record->Contact;
        $this->assertEquals($contacts->count(), 3, 'Checking the record number.');
        $this->assertEquals($contacts->getTargetTable(), 'contact_to', 'Checking the table occurrence name.');
        $this->assertNull($contacts->getTotalCount(), 'Checking NULL as the total record number.');
        $this->assertEquals($contacts->getFoundCount(), 3, 'Checking the found record number.');
        $this->assertEquals($contacts->getReturnedCount(), 3, 'Checking the returned record number.');

        foreach ($contacts as $item) {
            if ($pcounter === 0) {
                $this->assertEquals($item->field("datetime", "contact_to"), '12/01/2009 15:23:00', 'Portal field value has to match with defined value.');
            } else if ($pcounter === 1) {
                $this->assertEquals($item->field("datetime", "contact_to"), '12/02/2009 15:23:00', 'Portal field value has to match with defined value.');
            } else if ($pcounter === 2) {
                $this->assertEquals($item->field("datetime", "contact_to"), '12/03/2009 15:23:00', 'Portal field value has to match with defined value.');
            }
            $pcounter += 1;
        }
        $this->assertEquals($pcounter, 3, 'Cheking the record number in portal.');

        $this->assertEquals($record->count(), 1, 'The single record is just one record.');
        $currentRecord = $record->current();
        $this->assertEquals($currentRecord->id, 1, 'The single record can call current and return a Relation.');
        $this->assertEquals($record->getPortalNames(), ['Contact', 'History'], 'The single record returns portal names.');
        $this->assertEquals($record->getModId(), 6, 'The single record returns ModID.');
        $this->assertEquals($record->getRecordId(), 1, 'The single record returns RecordID.');
        $this->assertEquals($record->getTargetTable(),  'person_to', 'The single record returns the target table.');

        $pcount = 0;
        foreach ($record as $item) {
            $this->assertEquals($item->id, 1, 'The single record can iterate.');
            $pcount++;
        }
        $this->assertEquals($pcount, 1, 'The single record has to repeat just once.');
        $this->assertEquals($record->getTotalCount(), 3,'Checking the total record number for queried data.');
        $this->assertEquals($record->getFoundCount(), 3, 'Checking the found record number for queried data.');
        $this->assertEquals($record->getReturnedCount(), 1, 'Checking the returned record number.');

    }

    /**
     * An in-memory session cache, so the library's use of the cache can be tested without APCu.
     */
    private function makeMemorySessionCache()
    {
        return new class extends SessionCache\AbstractSessionCache {
            /** @var array<string, string> */
            private array $store = [];

            public function get(): ?string
            {
                return $this->store[$this->key] ?? null;
            }

            public function set(string $value): bool
            {
                $this->store[$this->key] = $value;
                return true;
            }

            public function delete(): bool
            {
                $existed = isset($this->store[$this->key]);
                unset($this->store[$this->key]);
                return $existed;
            }
        };
    }

    /**
     * A provider that answers each Data API call with the next of $responses, in order,
     * and records the method, path parameters and token of every call.
     * @param SessionCache\SessionCacheInterface $cache The session cache for the provider.
     * @param array<array{int, string}> $responses Pairs of FileMaker error code and token; the
     *                                            token is returned by a login and ignored otherwise.
     */
    private function makeScriptedProvider(SessionCache\SessionCacheInterface $cache, array $responses)
    {
        return new class($cache, $responses) extends Supporting\CommunicationProvider {
            /** @var list<array{method: string, params: array, token: ?string}> */
            public array $calls = [];

            /** @param array<array{int, string}> $responses */
            public function __construct(SessionCache\SessionCacheInterface $cache, private array $responses)
            {
                parent::__construct("TestDB", "web", "password", "localhost", "443", "https", null, $cache);
            }

            protected function callRestAPIWithoutRetry(array             $params,
                                                       bool              $isAddToken,
                                                       string            $method = 'GET',
                                                       string|array|null $request = null,
                                                       array|null        $addHeader = null,
                                                       bool              $isSystem = false,
                                                       string|null|false $directPath = null): void
            {
                $this->calls[] = ['method' => $method, 'params' => $params,
                    'token' => $isAddToken ? $this->accessToken : null];
                [$code, $token] = array_shift($this->responses)
                    ?? throw new Exception("No scripted response left for $method.");
                $this->curlInfo = ['http_code' => $code === 0 ? 200 : 401];
                $this->responseBody = json_decode(json_encode([
                    'response' => $code === 0 ? ['token' => $token] : new \stdClass(),
                    'messages' => [['code' => (string)$code, 'message' => $code === 0 ? 'OK' : 'Error']],
                ]));
                if ($code !== 0) {
                    throw new Exception("FileMaker Data API / Error Code: $code", $code);
                }
            }
        };
    }

    public function test_TokenRejectionKeepsNewerCachedToken()
    {
        // This process holds 'stale'; another worker has since stored 'fresh' in the cache.
        $cache = $this->makeMemorySessionCache();
        $provider = $this->makeScriptedProvider($cache, [[952, ''], [0, '']]);
        $cache->set('fresh');
        $provider->accessToken = 'stale';

        $provider->callRestAPI(['layouts' => null], true);

        $this->assertEquals('fresh', $cache->get(),
            'A rejected token must not clear a different token another worker stored in the cache.');
        $this->assertEquals([['GET', 'stale'], ['GET', 'fresh']],
            array_map(fn($call) => [$call['method'], $call['token']], $provider->calls),
            'The request must be retried with the cached token, without logging in again.');
    }

    public function test_TokenRejectionReplacesDeadCachedToken()
    {
        // This process holds 'stale'; the cache holds 'fresh', which the server rejects too.
        $cache = $this->makeMemorySessionCache();
        $provider = $this->makeScriptedProvider($cache, [[952, ''], [952, ''], [0, 'new'], [0, '']]);
        $cache->set('fresh');
        $provider->accessToken = 'stale';

        $provider->callRestAPI(['layouts' => null], true);

        $this->assertEquals('new', $cache->get(), 'A rejected cached token must be replaced by a new login.');
        $this->assertEquals([['GET', 'stale'], ['GET', 'fresh'], ['POST', null], ['GET', 'new']],
            array_map(fn($call) => [$call['method'], $call['token']], $provider->calls),
            'After the cached token is rejected too, the request must be retried after logging in again.');
    }

    public function test_TokenRejectionDoesNotResendAfterSessionClosedMidRequest()
    {
        // This process holds 'stale'; the cache holds 'fresh', whose session is closed while the
        // retry with it runs, so the server answers 112 after the request may have partly run.
        $cache = $this->makeMemorySessionCache();
        $provider = $this->makeScriptedProvider($cache, [[952, ''], [112, '']]);
        $cache->set('fresh');
        $provider->accessToken = 'stale';

        try {
            $provider->callRestAPI(['layouts' => null], true, 'POST');
            $this->fail('The 112 error of the retry must be thrown.');
        } catch (Exception $e) {
            $this->assertEquals(112, $e->getCode(), 'The 112 error of the retry must be thrown.');
        }

        $this->assertEquals([['POST', 'stale'], ['POST', 'fresh']],
            array_map(fn($call) => [$call['method'], $call['token']], $provider->calls),
            'A request that may have partly run must not be sent a third time.');
    }

    public function test_TokenRejectionReplacesDeadTokenCachedDuringRelogin()
    {
        // The cache holds the rejected 'stale'. Right after it is cleared, another worker stores
        // 'fresh', which the re-login adopts, and which the server rejects too.
        $cache = new class extends SessionCache\AbstractSessionCache {
            public ?string $token = 'stale';
            private int $deletes = 0;

            public function get(): ?string
            {
                return $this->token;
            }

            public function set(string $value): bool
            {
                $this->token = $value;
                return true;
            }

            public function delete(): bool
            {
                $this->token = $this->deletes++ === 0 ? 'fresh' : null;
                return true;
            }
        };
        $provider = $this->makeScriptedProvider($cache, [[952, ''], [952, ''], [0, 'new'], [0, '']]);
        $provider->accessToken = 'stale';

        $provider->callRestAPI(['layouts' => null], true);

        $this->assertEquals('new', $cache->get(), 'A rejected token adopted during the re-login must be replaced.');
        $this->assertEquals([['GET', 'stale'], ['GET', 'fresh'], ['POST', null], ['GET', 'new']],
            array_map(fn($call) => [$call['method'], $call['token']], $provider->calls),
            'After the adopted token is rejected too, the request must be retried after logging in again.');
    }

    public function test_TokenRejectionClearsSameCachedToken()
    {
        $cache = $this->makeMemorySessionCache();
        $provider = $this->makeScriptedProvider($cache, [[952, ''], [0, 'new'], [0, '']]);
        $cache->set('stale');
        $provider->accessToken = 'stale';

        $provider->callRestAPI(['layouts' => null], true);

        $this->assertEquals('new', $cache->get(), 'A rejected token in the cache must be replaced by a new login.');
        $this->assertEquals([['GET', 'stale'], ['POST', null], ['GET', 'new']],
            array_map(fn($call) => [$call['method'], $call['token']], $provider->calls),
            'The request must be retried after logging in again.');
        $this->assertEquals(['sessions' => null], $provider->calls[1]['params'], 'The second call must be a login.');
    }
}
