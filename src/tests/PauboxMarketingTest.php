<?php
use PHPUnit\Framework\TestCase;
use Paubox\PauboxMarketing;
use Paubox\Marketing\PauboxMarketingException;

require_once dirname(dirname(__DIR__)) . '/vendor/autoload.php';
require_once dirname(__DIR__) . "/PauboxMarketing.php";
require_once dirname(__DIR__) . "/marketing/PauboxMarketingException.php";

class MarketingRecordingApiHelper
{
    public $calls = [];
    private $responses;

    public function __construct($responses)
    {
        $this->responses = $responses;
    }

    public function callToAPIByGetWithResponse($uri, $auth)
    {
        return $this->record('GET', $uri, $auth, null);
    }

    public function callToAPIByPostWithResponse($uri, $auth, $body)
    {
        return $this->record('POST', $uri, $auth, $body);
    }

    public function callToAPIByPatchWithResponse($uri, $auth, $body)
    {
        return $this->record('PATCH', $uri, $auth, $body);
    }

    public function callToAPIByDeleteWithResponse($uri, $auth)
    {
        return $this->record('DELETE', $uri, $auth, null);
    }

    public function callToAPIByPostMultipartWithResponse($uri, $auth, $fields, $files)
    {
        $this->calls[] = ['verb' => 'MULTIPART', 'uri' => $uri, 'auth' => $auth, 'body' => $fields, 'files' => $files];
        return $this->next();
    }

    private function record($verb, $uri, $auth, $body)
    {
        $this->calls[] = ['verb' => $verb, 'uri' => $uri, 'auth' => $auth, 'body' => $body];
        return $this->next();
    }

    private function next()
    {
        $next = array_shift($this->responses);
        if ($next instanceof \Exception) {
            throw $next;
        }
        return (object) ['code' => $next[0], 'raw_body' => $next[1]];
    }
}

class StubbedMarketing extends PauboxMarketing
{
    public $helper;

    protected function apiHelper()
    {
        return $this->helper;
    }
}

class PauboxMarketingTest extends TestCase
{
    const ID = '0192f0c4-0000-7000-8000-000000000001';
    const ID2 = '0192f0c4-0000-7000-8000-000000000002';
    const BASE = 'https://api.paubox.com/v1/email';
    const OK = '{"object":"thing","id":"0192f0c4-0000-7000-8000-000000000001"}';

    private function client($responses, $apiKey = 'test-key', $baseUrl = null)
    {
        $client = new StubbedMarketing($apiKey, $baseUrl);
        $client->helper = new MarketingRecordingApiHelper($responses);
        return $client;
    }

    public function routeProvider()
    {
        $id = self::ID;
        $id2 = self::ID2;
        $empty = new \stdClass();

        return [
            'listContacts' => ['listContacts', [], 'GET', '/contacts', null],
            'createContact' => ['createContact', [['email' => 'jane@example.com']], 'POST', '/contacts', ['email' => 'jane@example.com']],
            'getContact' => ['getContact', [$id], 'GET', "/contacts/$id", null],
            'updateContact' => ['updateContact', [$id, ['first_name' => 'Jane']], 'PATCH', "/contacts/$id", ['first_name' => 'Jane']],
            'deleteContact' => ['deleteContact', [$id], 'DELETE', "/contacts/$id", null],
            'restoreContact' => ['restoreContact', [$id], 'POST', "/contacts/$id/restore", $empty],
            'listContactSegments' => ['listContactSegments', [$id], 'GET', "/contacts/$id/segments", null],
            'addContactToSegment' => ['addContactToSegment', [$id, $id2], 'POST', "/contacts/$id/segments/$id2", $empty],
            'removeContactFromSegment' => ['removeContactFromSegment', [$id, $id2], 'DELETE', "/contacts/$id/segments/$id2", null],
            'listContactTopics' => ['listContactTopics', [$id], 'GET', "/contacts/$id/topics", null],
            'updateContactTopics' => ['updateContactTopics', [$id, ['topics' => [['id' => $id2, 'subscription' => 'opt_out']]]], 'PATCH', "/contacts/$id/topics", ['topics' => [['id' => $id2, 'subscription' => 'opt_out']]]],
            'listContactActivity' => ['listContactActivity', [$id, ['type' => 'opened']], 'GET', "/contacts/$id/activity?type=opened", null],
            'getContactEngagement' => ['getContactEngagement', [$id], 'GET', "/contacts/$id/engagement", null],
            'listContactConsentHistory' => ['listContactConsentHistory', [$id], 'GET', "/contacts/$id/consent-history", null],

            'listContactProperties' => ['listContactProperties', [], 'GET', '/contact-properties', null],
            'createContactProperty' => ['createContactProperty', [['key' => 'plan', 'type' => 'string']], 'POST', '/contact-properties', ['key' => 'plan', 'type' => 'string']],
            'getContactProperty' => ['getContactProperty', [$id], 'GET', "/contact-properties/$id", null],
            'updateContactProperty' => ['updateContactProperty', [$id, ['label' => 'Plan']], 'PATCH', "/contact-properties/$id", ['label' => 'Plan']],
            'deleteContactProperty' => ['deleteContactProperty', [$id], 'DELETE', "/contact-properties/$id", null],

            'listContactImports' => ['listContactImports', [['status' => 'completed']], 'GET', '/contacts/imports?status=completed', null],
            'createContactImport' => ['createContactImport', [['file_name' => 'c.csv', 'content_type' => 'text/csv', 'size_bytes' => 10]], 'POST', '/contacts/imports', ['file_name' => 'c.csv', 'content_type' => 'text/csv', 'size_bytes' => 10]],
            'getContactImport' => ['getContactImport', [$id], 'GET', "/contacts/imports/$id", null],
            'previewContactImport' => ['previewContactImport', [$id], 'GET', "/contacts/imports/$id/preview", null],
            'startContactImport' => ['startContactImport', [$id, ['column_map' => ['email' => 'Email']]], 'POST', "/contacts/imports/$id/start", ['column_map' => ['email' => 'Email']]],

            'listSegments' => ['listSegments', [['type' => 'static']], 'GET', '/segments?type=static', null],
            'createSegment' => ['createSegment', [['name' => 'Pro']], 'POST', '/segments', ['name' => 'Pro']],
            'previewSegment' => ['previewSegment', [['filter' => ['type' => 'and', 'rules' => []]]], 'POST', '/segments/preview', ['filter' => ['type' => 'and', 'rules' => []]]],
            'getSegmentMetrics' => ['getSegmentMetrics', [['metrics' => ['contacts', 'growth'], 'segment_id' => $id]], 'GET', "/segments/metrics?metrics=contacts%2Cgrowth&segment_id=$id", null],
            'getSegment' => ['getSegment', [$id], 'GET', "/segments/$id", null],
            'updateSegment' => ['updateSegment', [$id, ['name' => 'Pro 2']], 'PATCH', "/segments/$id", ['name' => 'Pro 2']],
            'deleteSegment' => ['deleteSegment', [$id], 'DELETE', "/segments/$id", null],
            'listSegmentContacts' => ['listSegmentContacts', [$id], 'GET', "/segments/$id/contacts", null],
            'addFormToSegment' => ['addFormToSegment', [$id, 'form-123'], 'POST', "/segments/$id/forms", ['form_id' => 'form-123']],
            'removeFormFromSegment' => ['removeFormFromSegment', [$id, 'form-123'], 'DELETE', "/segments/$id/forms/form-123", null],

            'listTopics' => ['listTopics', [], 'GET', '/topics', null],
            'createTopic' => ['createTopic', [['name' => 'News', 'default_subscription' => 'opt_in']], 'POST', '/topics', ['name' => 'News', 'default_subscription' => 'opt_in']],
            'getTopic' => ['getTopic', [$id], 'GET', "/topics/$id", null],
            'updateTopic' => ['updateTopic', [$id, ['visibility' => 'private']], 'PATCH', "/topics/$id", ['visibility' => 'private']],
            'deleteTopic' => ['deleteTopic', [$id], 'DELETE', "/topics/$id", null],

            'listEvents' => ['listEvents', [['system' => false, 'search' => 'plan']], 'GET', '/events?system=false&search=plan', null],
            'createEvent' => ['createEvent', [['name' => 'plan_upgraded']], 'POST', '/events', ['name' => 'plan_upgraded']],
            'sendEvent' => ['sendEvent', [['event' => 'plan_upgraded', 'email' => 'jane@example.com']], 'POST', '/events/send', ['event' => 'plan_upgraded', 'email' => 'jane@example.com']],
            'getEvent' => ['getEvent', ['plan_upgraded'], 'GET', '/events/plan_upgraded', null],
            'updateEvent' => ['updateEvent', ['plan_upgraded', ['schema' => ['plan' => 'string']]], 'PATCH', '/events/plan_upgraded', ['schema' => ['plan' => 'string']]],
            'deleteEvent' => ['deleteEvent', [$id], 'DELETE', "/events/$id", null],

            'listBroadcasts' => ['listBroadcasts', [['status' => 'draft']], 'GET', '/broadcasts?status=draft', null],
            'createBroadcast' => ['createBroadcast', [['segment_id' => $id, 'from' => 'news@example.com', 'subject' => 'Hi']], 'POST', '/broadcasts', ['segment_id' => $id, 'from' => 'news@example.com', 'subject' => 'Hi']],
            'getBroadcastMetrics' => ['getBroadcastMetrics', [['granularity' => 'weekly', 'broadcast_id' => [$id, $id2]]], 'GET', "/broadcasts/metrics?granularity=weekly&broadcast_id=$id%2C$id2", null],
            'getBroadcast' => ['getBroadcast', [$id], 'GET', "/broadcasts/$id", null],
            'updateBroadcast' => ['updateBroadcast', [$id, ['subject' => 'Hello']], 'PATCH', "/broadcasts/$id", ['subject' => 'Hello']],
            'deleteBroadcast' => ['deleteBroadcast', [$id], 'DELETE', "/broadcasts/$id", null],
            'duplicateBroadcast' => ['duplicateBroadcast', [$id], 'POST', "/broadcasts/$id/duplicate", $empty],
            'getBroadcastAudience' => ['getBroadcastAudience', [$id], 'GET', "/broadcasts/$id/audience", null],
            'previewBroadcast' => ['previewBroadcast', [$id], 'POST', "/broadcasts/$id/preview", $empty],
            'sendBroadcastTest' => ['sendBroadcastTest', [$id, ['to' => ['qa@example.com']]], 'POST', "/broadcasts/$id/test", ['to' => ['qa@example.com']]],
            'sendBroadcast' => ['sendBroadcast', [$id, ['scheduled_at' => 'in 2 hours', 'expected_recipients_count' => 1200]], 'POST', "/broadcasts/$id/send", ['scheduled_at' => 'in 2 hours', 'expected_recipients_count' => 1200]],
            'cancelBroadcast' => ['cancelBroadcast', [$id], 'POST', "/broadcasts/$id/cancel", $empty],
            'listBroadcastRecipients' => ['listBroadcastRecipients', [$id, 'opened', ['limit' => 10]], 'GET', "/broadcasts/$id/recipients?type=opened&limit=10", null],
            'listBroadcastClickedLinks' => ['listBroadcastClickedLinks', [$id], 'GET', "/broadcasts/$id/clicked-links", null],

            'listAutomations' => ['listAutomations', [['status' => 'enabled']], 'GET', '/automations?status=enabled', null],
            'createAutomation' => ['createAutomation', [['name' => 'Follow-up']], 'POST', '/automations', ['name' => 'Follow-up']],
            'getAutomationMetrics' => ['getAutomationMetrics', [['automation_id' => [$id]]], 'GET', "/automations/metrics?automation_id=$id", null],
            'getAutomation' => ['getAutomation', [$id], 'GET', "/automations/$id", null],
            'updateAutomation' => ['updateAutomation', [$id, ['status' => 'enabled']], 'PATCH', "/automations/$id", ['status' => 'enabled']],
            'deleteAutomation' => ['deleteAutomation', [$id], 'DELETE', "/automations/$id", null],
            'duplicateAutomation' => ['duplicateAutomation', [$id], 'POST', "/automations/$id/duplicate", $empty],
            'stopAutomation' => ['stopAutomation', [$id, ['cancel_runs' => true]], 'POST', "/automations/$id/stop", ['cancel_runs' => true]],
            'listAutomationRuns' => ['listAutomationRuns', [$id, ['status' => 'running', 'contact_id' => $id2]], 'GET', "/automations/$id/runs?status=running&contact_id=$id2", null],
            'getAutomationRun' => ['getAutomationRun', [$id, $id2], 'GET', "/automations/$id/runs/$id2", null],

            'listExports' => ['listExports', [], 'GET', '/exports', null],
            'createExport' => ['createExport', [['type' => 'contacts']], 'POST', '/exports', ['type' => 'contacts']],
            'getExport' => ['getExport', [$id], 'GET', "/exports/$id", null],

            'listAuditLog' => ['listAuditLog', [['action' => 'broadcast.scheduled', 'start_date' => '2026-10-01', 'limit' => 50]], 'GET', '/audit-log?action=broadcast.scheduled&start_date=2026-10-01&limit=50', null],

            'getSettings' => ['getSettings', [], 'GET', '/settings', null],
            'updateSettings' => ['updateSettings', [['business' => ['company_name' => 'Acme']]], 'PATCH', '/settings', ['business' => ['company_name' => 'Acme']]],

            'listTemplates' => ['listTemplates', [['folder_id' => $id]], 'GET', "/templates?folder_id=$id", null],
            'createTemplate' => ['createTemplate', [['name' => 'Welcome', 'html' => '<p>Hi</p>']], 'POST', '/templates', ['name' => 'Welcome', 'html' => '<p>Hi</p>']],
            'getTemplate' => ['getTemplate', ['welcome'], 'GET', '/templates/welcome', null],
            'updateTemplate' => ['updateTemplate', ['welcome', ['subject' => 'Hi']], 'PATCH', '/templates/welcome', ['subject' => 'Hi']],
            'deleteTemplate' => ['deleteTemplate', [$id], 'DELETE', "/templates/$id", null],
            'publishTemplate' => ['publishTemplate', ['welcome'], 'POST', '/templates/welcome/publish', $empty],
            'duplicateTemplate' => ['duplicateTemplate', ['welcome'], 'POST', '/templates/welcome/duplicate', $empty],
            'renderTemplate' => ['renderTemplate', ['welcome', ['variables' => ['name' => 'Jane']]], 'POST', '/templates/welcome/render', ['variables' => ['name' => 'Jane']]],
            'revertTemplate' => ['revertTemplate', ['welcome', ['version_id' => $id2]], 'POST', '/templates/welcome/revert', ['version_id' => $id2]],
            'listTemplateVersions' => ['listTemplateVersions', ['welcome'], 'GET', '/templates/welcome/versions', null],
            'getTemplateVersion' => ['getTemplateVersion', ['welcome', $id2], 'GET', "/templates/welcome/versions/$id2", null],

            'listTemplateFolders' => ['listTemplateFolders', [], 'GET', '/template-folders', null],
            'createTemplateFolder' => ['createTemplateFolder', [['name' => 'Onboarding']], 'POST', '/template-folders', ['name' => 'Onboarding']],
            'getTemplateFolder' => ['getTemplateFolder', [$id], 'GET', "/template-folders/$id", null],
            'updateTemplateFolder' => ['updateTemplateFolder', [$id, ['name' => 'Renamed']], 'PATCH', "/template-folders/$id", ['name' => 'Renamed']],
            'deleteTemplateFolder' => ['deleteTemplateFolder', [$id], 'DELETE', "/template-folders/$id", null],

            'listSuppressions' => ['listSuppressions', [['origin' => 'manual', 'reason' => 'bounce']], 'GET', '/suppressions?origin=manual&reason=bounce', null],
            'createSuppression' => ['createSuppression', [['email' => 'jane@example.com']], 'POST', '/suppressions', ['email' => 'jane@example.com']],
            'getSuppression' => ['getSuppression', [$id], 'GET', "/suppressions/$id", null],
            'deleteSuppression' => ['deleteSuppression', ['jane@example.com'], 'DELETE', '/suppressions/jane%40example.com', null],
            'addSuppressions' => ['addSuppressions', [['emails' => ['a@example.com', 'b@example.com']]], 'POST', '/suppressions/batch/add', ['emails' => ['a@example.com', 'b@example.com']]],
            'removeSuppressions' => ['removeSuppressions', [['ids' => [$id]]], 'POST', '/suppressions/batch/remove', ['ids' => [$id]]],
        ];
    }

    /**
     * @dataProvider routeProvider
     */
    public function testRoute_SendsTheContractVerbPathAndBody($method, $args, $verb, $path, $body)
    {
        $client = $this->client([[200, self::OK]]);

        $result = call_user_func_array([$client, $method], $args);

        $this->assertCount(1, $client->helper->calls);
        $call = $client->helper->calls[0];
        $this->assertEquals($verb, $call['verb']);
        $this->assertEquals(self::BASE . $path, $call['uri']);
        $this->assertEquals('Bearer test-key', $call['auth']);
        $this->assertEquals($body, $call['body']);
        $this->assertEquals(self::ID, $result->id);
    }

    public function testRoute_CoversEveryPublicOperation()
    {
        $methods = array_filter(
            (new ReflectionClass(PauboxMarketing::class))->getMethods(ReflectionMethod::IS_PUBLIC),
            function ($m) {
                return $m->class === PauboxMarketing::class && $m->name !== '__construct';
            }
        );
        $names = array_map(function ($m) {
            return $m->name;
        }, $methods);
        $covered = array_merge(array_keys($this->routeProvider()), ['createContactImportFromFile']);

        sort($names);
        sort($covered);
        $this->assertEquals($covered, $names);
        $this->assertCount(98, $names);
    }

    public function testPaging_SendsLimitAfterAndBefore()
    {
        $client = $this->client([[200, '{"object":"list","has_more":false,"data":[]}'], [200, '{"object":"list","has_more":false,"data":[]}']]);

        $client->listContacts(['limit' => 100, 'after' => self::ID]);
        $client->listTopics(['before' => self::ID2]);

        $this->assertEquals(self::BASE . '/contacts?limit=100&after=' . self::ID, $client->helper->calls[0]['uri']);
        $this->assertEquals(self::BASE . '/topics?before=' . self::ID2, $client->helper->calls[1]['uri']);
    }

    public function testQuery_EncodesArraysAsCommaListsAndBooleansAsWords()
    {
        $client = $this->client([[200, '{"object":"list","has_more":false,"data":[]}']]);

        $client->listContacts(['status' => ['subscribed', 'unsubscribed'], 'deleted' => true, 'search' => 'jane doe']);

        $this->assertEquals(
            self::BASE . '/contacts?search=jane%20doe&deleted=true&status=subscribed%2Cunsubscribed',
            $client->helper->calls[0]['uri']
        );
    }

    public function testQuery_SkipsNullValues()
    {
        $client = $this->client([[200, '{"object":"list","has_more":false,"data":[]}']]);

        $client->listSegments(['limit' => null]);

        $this->assertEquals(self::BASE . '/segments', $client->helper->calls[0]['uri']);
    }

    public function testQuery_RejectsUnknownKeysNamingTheKey()
    {
        $client = $this->client([]);

        try {
            $client->listContacts(['segmentId' => self::ID]);
            $this->fail('Expected InvalidArgumentException');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString("'segmentId'", $e->getMessage());
            $this->assertEmpty($client->helper->calls);
        }
    }

    public function testRecipients_RequiresType()
    {
        $client = $this->client([]);

        $this->expectException(PauboxMarketingException::class);
        try {
            $client->listBroadcastRecipients(self::ID, '');
        } finally {
            $this->assertEmpty($client->helper->calls);
        }
    }

    public function testRecipients_RejectsTypeInParams()
    {
        $client = $this->client([]);

        $this->expectException(PauboxMarketingException::class);
        try {
            $client->listBroadcastRecipients(self::ID, 'opened', ['type' => 'clicked']);
        } finally {
            $this->assertEmpty($client->helper->calls);
        }
    }

    public function testRecipients_SendsTypeWithFilters()
    {
        $client = $this->client([[200, '{"object":"list","has_more":false,"data":[]}']]);

        $client->listBroadcastRecipients(self::ID, 'bounced', ['bounce_type' => 'hard', 'email' => 'jane doe@example.com']);

        $this->assertEquals(
            self::BASE . '/broadcasts/' . self::ID . '/recipients?type=bounced&email=jane%20doe%40example.com&bounce_type=hard',
            $client->helper->calls[0]['uri']
        );
    }

    public function testUpdateEvent_AcceptsANullSchema()
    {
        $client = $this->client([[200, '{"object":"event","id":"' . self::ID . '"}']]);

        $client->updateEvent('plan_upgraded', ['schema' => null]);

        $this->assertSame(['schema' => null], $client->helper->calls[0]['body']);
        $this->assertSame('{"schema":null}', json_encode($client->helper->calls[0]['body']));
    }

    public function testQuery_RejectsNonArrayParams()
    {
        $client = $this->client([]);

        $this->expectException(PauboxMarketingException::class);
        try {
            $client->listContacts('limit=5');
        } finally {
            $this->assertEmpty($client->helper->calls);
        }
    }

    public function testList_ReturnsTheEnvelope()
    {
        $client = $this->client([[200,
            '{"object":"list","has_more":true,"data":[{"object":"topic","id":"' . self::ID . '","name":"News"}]}']]);

        $result = $client->listTopics(['limit' => 1]);

        $this->assertEquals('list', $result->object);
        $this->assertTrue($result->has_more);
        $this->assertCount(1, $result->data);
        $this->assertEquals('News', $result->data[0]->name);
    }

    public function testCreate_ReturnsObjectAndId()
    {
        $client = $this->client([[201, '{"object":"contact","id":"' . self::ID . '"}']]);

        $result = $client->createContact(['email' => 'jane@example.com', 'first_name' => 'Jane']);

        $this->assertEquals('contact', $result->object);
        $this->assertEquals(self::ID, $result->id);
        $this->assertEquals(['email' => 'jane@example.com', 'first_name' => 'Jane'], $client->helper->calls[0]['body']);
    }

    public function testDelete_ReturnsTheDeletedEnvelope()
    {
        $client = $this->client([[200, '{"object":"segment","id":"' . self::ID . '","deleted":true}']]);

        $result = $client->deleteSegment(self::ID);

        $this->assertEquals('segment', $result->object);
        $this->assertEquals(self::ID, $result->id);
        $this->assertTrue($result->deleted);
    }

    public function testEventSend_Accepts202()
    {
        $client = $this->client([[202, '{"object":"event","event":"plan_upgraded","contact_id":"' . self::ID . '"}']]);

        $result = $client->sendEvent(['event' => 'plan_upgraded', 'contact_id' => self::ID]);

        $this->assertEquals(self::ID, $result->contact_id);
    }

    public function testContact_IsAddressableByEncodedEmail()
    {
        $client = $this->client([[200, '{"object":"contact","id":"' . self::ID . '","email":"jane+news@example.com"}']]);

        $contact = $client->getContact('jane+news@example.com');

        $this->assertEquals(self::BASE . '/contacts/jane%2Bnews%40example.com', $client->helper->calls[0]['uri']);
        $this->assertEquals('jane+news@example.com', $contact->email);
    }

    public function testError_MapsTheEnvelopeOntoTheException()
    {
        $body = '{"statusCode":404,"name":"not_found","message":"contact not found"}';
        $client = $this->client([[404, $body]]);

        try {
            $client->getContact(self::ID);
            $this->fail('Expected PauboxMarketingException');
        } catch (PauboxMarketingException $e) {
            $this->assertEquals(404, $e->getStatusCode());
            $this->assertEquals('not_found', $e->getErrorName());
            $this->assertStringContainsString('HTTP 404 not_found: contact not found', $e->getMessage());
            $this->assertEquals(self::BASE . '/contacts/' . self::ID, $e->getUrl());
            $this->assertEquals($body, $e->getResponseBody());
        }
    }

    public function testError_MapsTheInvalidApiKeyBody()
    {
        $body = '{"statusCode":403,"name":"invalid_api_key","message":"API key is invalid"}';
        $client = $this->client([[403, $body]]);

        try {
            $client->listContacts();
            $this->fail('Expected PauboxMarketingException');
        } catch (PauboxMarketingException $e) {
            $this->assertEquals(403, $e->getStatusCode());
            $this->assertEquals('invalid_api_key', $e->getErrorName());
            $this->assertStringContainsString('HTTP 403 invalid_api_key: API key is invalid', $e->getMessage());
        }
    }

    public function testError_MapsTheErrorsArrayBodyFromTemplatesAndSuppressions()
    {
        $body = '{"errors":[{"code":401,"details":"Access token is missing or does not match endpoint username","title":"Invalid Access Token"}]}';
        $client = $this->client([[401, $body], [401, $body]]);

        foreach (['listTemplates', 'listSuppressions'] as $method) {
            try {
                $client->$method();
                $this->fail('Expected PauboxMarketingException');
            } catch (PauboxMarketingException $e) {
                $this->assertEquals(401, $e->getStatusCode());
                $this->assertEquals('Invalid Access Token', $e->getErrorName());
                $this->assertStringContainsString(
                    'HTTP 401 Invalid Access Token: Access token is missing or does not match endpoint username',
                    $e->getMessage()
                );
                $this->assertEquals($body, $e->getResponseBody());
            }
        }
    }

    public function testError_KeepsValidationErrorName()
    {
        $client = $this->client([[422, '{"statusCode":422,"name":"validation_error","message":"`email`: is required"}']]);

        try {
            $client->createContact(['email' => 'not-an-email']);
            $this->fail('Expected PauboxMarketingException');
        } catch (PauboxMarketingException $e) {
            $this->assertEquals(422, $e->getStatusCode());
            $this->assertEquals('validation_error', $e->getErrorName());
        }
    }

    public function testError_SurvivesANonJsonBody()
    {
        $client = $this->client([[502, '<html>bad gateway</html>']]);

        try {
            $client->listContacts();
            $this->fail('Expected PauboxMarketingException');
        } catch (PauboxMarketingException $e) {
            $this->assertEquals(502, $e->getStatusCode());
            $this->assertNull($e->getErrorName());
            $this->assertStringContainsString('HTTP 502', $e->getMessage());
        }
    }

    public function testError_InvalidJsonOnSuccessThrows()
    {
        $client = $this->client([[200, 'not json']]);

        $this->expectException(PauboxMarketingException::class);
        $client->getSettings();
    }

    public function testError_TransportFailureIsWrapped()
    {
        $client = $this->client([new \Httpful\Exception\ConnectionErrorException('Unable to connect')]);

        try {
            $client->listContacts();
            $this->fail('Expected PauboxMarketingException');
        } catch (PauboxMarketingException $e) {
            $this->assertNull($e->getStatusCode());
            $this->assertInstanceOf(\Httpful\Exception\ConnectionErrorException::class, $e->getPrevious());
            $this->assertEquals(self::BASE . '/contacts', $e->getUrl());
        }
    }

    public function badUuidProvider()
    {
        return [
            'integer' => [1],
            'not a uuid' => ['abc'],
            'path traversal' => ['../settings'],
            'slash' => [self::ID . '/x'],
            'empty' => [''],
            'null' => [null],
        ];
    }

    /**
     * @dataProvider badUuidProvider
     */
    public function testUuid_RejectsBadIdsBeforeAnyRequest($id)
    {
        $client = $this->client([]);

        $this->expectException(PauboxMarketingException::class);
        try {
            $client->getSegment($id);
        } finally {
            $this->assertEmpty($client->helper->calls);
        }
    }

    public function badSegmentProvider()
    {
        return [
            'empty' => [''],
            'dot' => ['.'],
            'dot dot' => ['..'],
            'null' => [null],
            'array' => [['x']],
        ];
    }

    /**
     * @dataProvider badSegmentProvider
     */
    public function testPathSegment_RejectsValuesThatRetargetTheRequest($value)
    {
        $client = $this->client([]);

        $this->expectException(PauboxMarketingException::class);
        try {
            $client->getContact($value);
        } finally {
            $this->assertEmpty($client->helper->calls);
        }
    }

    public function testPathSegment_EncodesSlashes()
    {
        $client = $this->client([[200, self::OK]]);

        $client->getTemplate('a/../b');

        $this->assertEquals(self::BASE . '/templates/a%2F..%2Fb', $client->helper->calls[0]['uri']);
    }

    public function testPathSegment_EncodesSpacesAsPercent20()
    {
        $client = $this->client([[200, self::OK]]);

        $client->getEvent('plan upgraded');

        $this->assertEquals(self::BASE . '/events/plan%20upgraded', $client->helper->calls[0]['uri']);
    }

    public function missingRequiredProvider()
    {
        return [
            'createContact' => ['createContact', [['first_name' => 'Jane']]],
            'createContactProperty' => ['createContactProperty', [['key' => 'plan']]],
            'createContactImport' => ['createContactImport', [['file_name' => 'c.csv']]],
            'startContactImport' => ['startContactImport', [self::ID, []]],
            'createSegment' => ['createSegment', [[]]],
            'previewSegment' => ['previewSegment', [[]]],
            'createTopic' => ['createTopic', [['name' => 'News']]],
            'createEvent' => ['createEvent', [[]]],
            'sendEvent' => ['sendEvent', [['email' => 'jane@example.com']]],
            'updateEvent' => ['updateEvent', ['plan_upgraded', []]],
            'createBroadcast' => ['createBroadcast', [['segment_id' => self::ID, 'from' => 'a@example.com']]],
            'sendBroadcastTest' => ['sendBroadcastTest', [self::ID, []]],
            'createAutomation' => ['createAutomation', [[]]],
            'createExport' => ['createExport', [[]]],
            'createTemplate' => ['createTemplate', [['name' => 'Welcome']]],
            'revertTemplate' => ['revertTemplate', ['welcome', []]],
            'createTemplateFolder' => ['createTemplateFolder', [[]]],
            'updateTemplateFolder' => ['updateTemplateFolder', [self::ID, []]],
            'createSuppression' => ['createSuppression', [[]]],
            'addSuppressions' => ['addSuppressions', [[]]],
            'updateContactTopics' => ['updateContactTopics', [self::ID, []]],
            'removeSuppressions neither' => ['removeSuppressions', [[]]],
            'removeSuppressions both' => ['removeSuppressions', [['emails' => ['a@example.com'], 'ids' => [self::ID]]]],
            'params not an array' => ['createContact', ['jane@example.com']],
            'empty update' => ['updateContact', [self::ID, []]],
            'empty settings update' => ['updateSettings', [[]]],
            'empty form id' => ['addFormToSegment', [self::ID, '']],
        ];
    }

    /**
     * @dataProvider missingRequiredProvider
     */
    public function testValidation_RejectsBeforeAnyRequest($method, $args)
    {
        $client = $this->client([]);

        $this->expectException(PauboxMarketingException::class);
        try {
            call_user_func_array([$client, $method], $args);
        } finally {
            $this->assertEmpty($client->helper->calls);
        }
    }

    public function testEmptyBodyActions_SendAJsonObject()
    {
        $client = $this->client([[200, self::OK]]);

        $client->sendBroadcast(self::ID);

        $this->assertSame('{}', json_encode($client->helper->calls[0]['body']));
    }

    public function testImportFromFile_SendsMultipartWithEncodedFields()
    {
        $file = tempnam(sys_get_temp_dir(), 'pbm');
        file_put_contents($file, "Email\njane@example.com\n");
        $client = $this->client([[201, '{"object":"contact_import","id":"' . self::ID . '","status":"queued"}']]);

        try {
            $result = $client->createContactImportFromFile($file, [
                'column_map' => ['email' => 'Email'],
                'on_conflict' => 'skip',
                'trigger_automations' => false,
            ]);
        } finally {
            unlink($file);
        }

        $call = $client->helper->calls[0];
        $this->assertEquals('MULTIPART', $call['verb']);
        $this->assertEquals(self::BASE . '/contacts/imports', $call['uri']);
        $this->assertEquals('Bearer test-key', $call['auth']);
        $this->assertEquals([
            'column_map' => '{"email":"Email"}',
            'on_conflict' => 'skip',
            'trigger_automations' => 'false',
        ], $call['body']);
        $this->assertEquals(['file' => $file], $call['files']);
        $this->assertEquals('queued', $result->status);
    }

    public function testImportFromFile_RejectsUnknownFields()
    {
        $file = tempnam(sys_get_temp_dir(), 'pbm');
        file_put_contents($file, "Email\njane@example.com\n");
        $client = $this->client([]);

        try {
            $client->createContactImportFromFile($file, ['columnMap' => ['email' => 'Email']]);
            $this->fail('Expected InvalidArgumentException');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString("'columnMap'", $e->getMessage());
            $this->assertEmpty($client->helper->calls);
        } finally {
            unlink($file);
        }
    }

    public function testImportFromFile_RejectsAMissingFile()
    {
        $client = $this->client([]);

        $this->expectException(PauboxMarketingException::class);
        try {
            $client->createContactImportFromFile('/nonexistent/contacts.csv');
        } finally {
            $this->assertEmpty($client->helper->calls);
        }
    }

    public function testApiKey_IsRequired()
    {
        $original = getenv('PAUBOX_API_KEY');
        putenv('PAUBOX_API_KEY');

        try {
            $client = $this->client([], null);
            try {
                $client->listContacts();
                $this->fail('Expected PauboxMarketingException');
            } catch (PauboxMarketingException $e) {
                $this->assertStringContainsString('PAUBOX_API_KEY', $e->getMessage());
                $this->assertEmpty($client->helper->calls);
            }
        } finally {
            if ($original !== false) {
                putenv('PAUBOX_API_KEY=' . $original);
            }
        }
    }

    public function testApiKey_FallsBackToTheEnvironment()
    {
        $original = getenv('PAUBOX_API_KEY');
        putenv('PAUBOX_API_KEY=from-env');

        try {
            $client = $this->client([[200, self::OK]], null);

            $client->getSettings();

            $this->assertEquals('Bearer from-env', $client->helper->calls[0]['auth']);
        } finally {
            if ($original === false) {
                putenv('PAUBOX_API_KEY');
            } else {
                putenv('PAUBOX_API_KEY=' . $original);
            }
        }
    }

    public function testBaseUrl_IsOverridableAndTrimmed()
    {
        $client = $this->client([[200, self::OK]], 'k', 'https://api.staging.paubox.net/v1/email/');

        $client->getSettings();

        $this->assertEquals('https://api.staging.paubox.net/v1/email/settings', $client->helper->calls[0]['uri']);
    }

    public function testBaseUrl_DefaultsToTheEmailApi()
    {
        $this->assertEquals('https://api.paubox.com/v1/email', PauboxMarketing::DEFAULT_BASE_URL);
    }

    /**
     * @group network
     */
    public function testNetwork_ListsTopics()
    {
        if (!getenv('PAUBOX_API_KEY')) {
            $this->markTestSkipped('PAUBOX_API_KEY is not set.');
        }
        $marketing = new PauboxMarketing();

        $result = $marketing->listTopics(['limit' => 1]);

        $this->assertEquals('list', $result->object);
        $this->assertIsBool($result->has_more);
        $this->assertIsArray($result->data);
    }

    /**
     * @group network
     */
    public function testNetwork_UnknownContactIsNotFound()
    {
        if (!getenv('PAUBOX_API_KEY')) {
            $this->markTestSkipped('PAUBOX_API_KEY is not set.');
        }
        $marketing = new PauboxMarketing();

        try {
            $marketing->getContact('00000000-0000-7000-8000-000000000000');
            $this->fail('Expected PauboxMarketingException');
        } catch (PauboxMarketingException $e) {
            $this->assertEquals(404, $e->getStatusCode());
            $this->assertEquals('not_found', $e->getErrorName());
        }
    }
}
