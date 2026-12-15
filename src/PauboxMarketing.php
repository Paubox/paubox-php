<?php
namespace Paubox;

use Paubox\Marketing\PauboxMarketingException;

class PauboxMarketing
{
    const DEFAULT_BASE_URL = "https://api.paubox.com/v1/email";
    const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
    const PAGING_KEYS = ['limit', 'after', 'before'];
    const IMPORT_FIELD_KEYS = ['column_map', 'on_conflict', 'segments', 'topics', 'trigger_automations'];

    private $baseUrl;
    private $apiKey;

    public function __construct($apiKey = null, $baseUrl = null)
    {
        $this->apiKey = $apiKey ?: (getenv('PAUBOX_API_KEY') ?: null);
        $resolvedBaseUrl = $baseUrl ?: self::DEFAULT_BASE_URL;
        $this->baseUrl = rtrim($resolvedBaseUrl, '/');
    }

    public function listContacts($params = [])
    {
        $query = $this->buildQuery($params, array_merge(['segment_id', 'search', 'deleted', 'status'], self::PAGING_KEYS));
        return $this->request('listContacts', 'GET', '/contacts' . $query);
    }

    public function createContact($params)
    {
        $this->assertParams($params, ['email']);
        return $this->request('createContact', 'POST', '/contacts', $params);
    }

    public function getContact($contact)
    {
        return $this->request('getContact', 'GET', '/contacts/' . $this->segment($contact, 'contact'));
    }

    public function updateContact($contact, $params)
    {
        $path = '/contacts/' . $this->segment($contact, 'contact');
        $this->assertNonEmptyParams($params);
        return $this->request('updateContact', 'PATCH', $path, $params);
    }

    public function deleteContact($contact)
    {
        return $this->request('deleteContact', 'DELETE', '/contacts/' . $this->segment($contact, 'contact'));
    }

    public function restoreContact($contact)
    {
        $path = '/contacts/' . $this->segment($contact, 'contact') . '/restore';
        return $this->request('restoreContact', 'POST', $path, new \stdClass());
    }

    public function listContactSegments($contact, $params = [])
    {
        $path = '/contacts/' . $this->segment($contact, 'contact') . '/segments';
        return $this->request('listContactSegments', 'GET', $path . $this->buildQuery($params, self::PAGING_KEYS));
    }

    public function addContactToSegment($contact, $segmentId)
    {
        $path = '/contacts/' . $this->segment($contact, 'contact') . '/segments/' . $this->uuid($segmentId, 'segmentId');
        return $this->request('addContactToSegment', 'POST', $path, new \stdClass());
    }

    public function removeContactFromSegment($contact, $segmentId)
    {
        $path = '/contacts/' . $this->segment($contact, 'contact') . '/segments/' . $this->uuid($segmentId, 'segmentId');
        return $this->request('removeContactFromSegment', 'DELETE', $path);
    }

    public function listContactTopics($contact, $params = [])
    {
        $path = '/contacts/' . $this->segment($contact, 'contact') . '/topics';
        return $this->request('listContactTopics', 'GET', $path . $this->buildQuery($params, self::PAGING_KEYS));
    }

    public function updateContactTopics($contact, $params)
    {
        $path = '/contacts/' . $this->segment($contact, 'contact') . '/topics';
        $this->assertParams($params, ['topics']);
        return $this->request('updateContactTopics', 'PATCH', $path, $params);
    }

    public function listContactActivity($contact, $params = [])
    {
        $path = '/contacts/' . $this->segment($contact, 'contact') . '/activity';
        $query = $this->buildQuery($params, array_merge(['type'], self::PAGING_KEYS));
        return $this->request('listContactActivity', 'GET', $path . $query);
    }

    public function getContactEngagement($contact)
    {
        $path = '/contacts/' . $this->segment($contact, 'contact') . '/engagement';
        return $this->request('getContactEngagement', 'GET', $path);
    }

    public function listContactConsentHistory($contact, $params = [])
    {
        $path = '/contacts/' . $this->segment($contact, 'contact') . '/consent-history';
        return $this->request('listContactConsentHistory', 'GET', $path . $this->buildQuery($params, self::PAGING_KEYS));
    }

    public function listContactProperties($params = [])
    {
        return $this->request('listContactProperties', 'GET', '/contact-properties' . $this->buildQuery($params, self::PAGING_KEYS));
    }

    public function createContactProperty($params)
    {
        $this->assertParams($params, ['key', 'type']);
        return $this->request('createContactProperty', 'POST', '/contact-properties', $params);
    }

    public function getContactProperty($id)
    {
        return $this->request('getContactProperty', 'GET', '/contact-properties/' . $this->uuid($id, 'id'));
    }

    public function updateContactProperty($id, $params)
    {
        $path = '/contact-properties/' . $this->uuid($id, 'id');
        $this->assertNonEmptyParams($params);
        return $this->request('updateContactProperty', 'PATCH', $path, $params);
    }

    public function deleteContactProperty($id)
    {
        return $this->request('deleteContactProperty', 'DELETE', '/contact-properties/' . $this->uuid($id, 'id'));
    }

    public function listContactImports($params = [])
    {
        $query = $this->buildQuery($params, array_merge(['status'], self::PAGING_KEYS));
        return $this->request('listContactImports', 'GET', '/contacts/imports' . $query);
    }

    public function createContactImport($params)
    {
        $this->assertParams($params, ['file_name', 'content_type', 'size_bytes']);
        return $this->request('createContactImport', 'POST', '/contacts/imports', $params);
    }

    public function createContactImportFromFile($filePath, $params = [])
    {
        if (!is_string($filePath) || $filePath === '' || !is_file($filePath) || !is_readable($filePath)) {
            throw new PauboxMarketingException("filePath must be the path of a readable file.");
        }
        $this->assertParams($params);
        $this->assertKnownKeys($params, self::IMPORT_FIELD_KEYS);

        $fields = [];
        foreach (self::IMPORT_FIELD_KEYS as $key) {
            if (!array_key_exists($key, $params) || is_null($params[$key])) {
                continue;
            }
            $value = $params[$key];
            if (is_array($value)) {
                $value = json_encode($value);
            } elseif (is_bool($value)) {
                $value = $value ? 'true' : 'false';
            }
            $fields[$key] = $value;
        }

        $url = $this->baseUrl . '/contacts/imports';
        $auth = $this->getAuthHeader();
        try {
            $response = $this->apiHelper()->callToAPIByPostMultipartWithResponse($url, $auth, $fields, ['file' => $filePath]);
        } catch (\Httpful\Exception\ConnectionErrorException $e) {
            throw new PauboxMarketingException(
                "createContactImportFromFile failed: " . $e->getMessage(),
                null,
                $url,
                null,
                null,
                $e
            );
        }
        return $this->handleResponse('createContactImportFromFile', $url, $response);
    }

    public function getContactImport($id)
    {
        return $this->request('getContactImport', 'GET', '/contacts/imports/' . $this->uuid($id, 'id'));
    }

    public function previewContactImport($id)
    {
        return $this->request('previewContactImport', 'GET', '/contacts/imports/' . $this->uuid($id, 'id') . '/preview');
    }

    public function startContactImport($id, $params)
    {
        $path = '/contacts/imports/' . $this->uuid($id, 'id') . '/start';
        $this->assertParams($params, ['column_map']);
        return $this->request('startContactImport', 'POST', $path, $params);
    }

    public function listSegments($params = [])
    {
        $query = $this->buildQuery($params, array_merge(['type'], self::PAGING_KEYS));
        return $this->request('listSegments', 'GET', '/segments' . $query);
    }

    public function createSegment($params)
    {
        $this->assertParams($params, ['name']);
        return $this->request('createSegment', 'POST', '/segments', $params);
    }

    public function previewSegment($params)
    {
        $this->assertParams($params, ['filter']);
        return $this->request('previewSegment', 'POST', '/segments/preview', $params);
    }

    public function getSegmentMetrics($params = [])
    {
        $query = $this->buildQuery($params, ['metrics', 'dimensions', 'segment_id']);
        return $this->request('getSegmentMetrics', 'GET', '/segments/metrics' . $query);
    }

    public function getSegment($id)
    {
        return $this->request('getSegment', 'GET', '/segments/' . $this->uuid($id, 'id'));
    }

    public function updateSegment($id, $params)
    {
        $path = '/segments/' . $this->uuid($id, 'id');
        $this->assertNonEmptyParams($params);
        return $this->request('updateSegment', 'PATCH', $path, $params);
    }

    public function deleteSegment($id)
    {
        return $this->request('deleteSegment', 'DELETE', '/segments/' . $this->uuid($id, 'id'));
    }

    public function listSegmentContacts($id, $params = [])
    {
        $path = '/segments/' . $this->uuid($id, 'id') . '/contacts';
        return $this->request('listSegmentContacts', 'GET', $path . $this->buildQuery($params, self::PAGING_KEYS));
    }

    public function addFormToSegment($id, $formId)
    {
        $path = '/segments/' . $this->uuid($id, 'id') . '/forms';
        $this->segment($formId, 'formId');
        return $this->request('addFormToSegment', 'POST', $path, ['form_id' => $formId]);
    }

    public function removeFormFromSegment($id, $formId)
    {
        $path = '/segments/' . $this->uuid($id, 'id') . '/forms/' . $this->segment($formId, 'formId');
        return $this->request('removeFormFromSegment', 'DELETE', $path);
    }

    public function listTopics($params = [])
    {
        return $this->request('listTopics', 'GET', '/topics' . $this->buildQuery($params, self::PAGING_KEYS));
    }

    public function createTopic($params)
    {
        $this->assertParams($params, ['name', 'default_subscription']);
        return $this->request('createTopic', 'POST', '/topics', $params);
    }

    public function getTopic($id)
    {
        return $this->request('getTopic', 'GET', '/topics/' . $this->uuid($id, 'id'));
    }

    public function updateTopic($id, $params)
    {
        $path = '/topics/' . $this->uuid($id, 'id');
        $this->assertNonEmptyParams($params);
        return $this->request('updateTopic', 'PATCH', $path, $params);
    }

    public function deleteTopic($id)
    {
        return $this->request('deleteTopic', 'DELETE', '/topics/' . $this->uuid($id, 'id'));
    }

    public function listEvents($params = [])
    {
        $query = $this->buildQuery($params, array_merge(['system', 'search'], self::PAGING_KEYS));
        return $this->request('listEvents', 'GET', '/events' . $query);
    }

    public function createEvent($params)
    {
        $this->assertParams($params, ['name']);
        return $this->request('createEvent', 'POST', '/events', $params);
    }

    public function sendEvent($params)
    {
        $this->assertParams($params, ['event']);
        return $this->request('sendEvent', 'POST', '/events/send', $params);
    }

    public function getEvent($event)
    {
        return $this->request('getEvent', 'GET', '/events/' . $this->segment($event, 'event'));
    }

    public function updateEvent($event, $params)
    {
        $path = '/events/' . $this->segment($event, 'event');
        $this->assertParams($params, ['schema']);
        return $this->request('updateEvent', 'PATCH', $path, $params);
    }

    public function deleteEvent($event)
    {
        return $this->request('deleteEvent', 'DELETE', '/events/' . $this->segment($event, 'event'));
    }

    public function listBroadcasts($params = [])
    {
        $query = $this->buildQuery($params, array_merge(['status'], self::PAGING_KEYS));
        return $this->request('listBroadcasts', 'GET', '/broadcasts' . $query);
    }

    public function createBroadcast($params)
    {
        $this->assertParams($params, ['segment_id', 'from', 'subject']);
        return $this->request('createBroadcast', 'POST', '/broadcasts', $params);
    }

    public function getBroadcastMetrics($params = [])
    {
        $query = $this->buildQuery($params, [
            'start_date', 'end_date', 'timezone', 'granularity', 'metrics', 'dimensions', 'broadcast_id', 'domain',
        ]);
        return $this->request('getBroadcastMetrics', 'GET', '/broadcasts/metrics' . $query);
    }

    public function getBroadcast($id)
    {
        return $this->request('getBroadcast', 'GET', '/broadcasts/' . $this->uuid($id, 'id'));
    }

    public function updateBroadcast($id, $params)
    {
        $path = '/broadcasts/' . $this->uuid($id, 'id');
        $this->assertNonEmptyParams($params);
        return $this->request('updateBroadcast', 'PATCH', $path, $params);
    }

    public function deleteBroadcast($id)
    {
        return $this->request('deleteBroadcast', 'DELETE', '/broadcasts/' . $this->uuid($id, 'id'));
    }

    public function duplicateBroadcast($id)
    {
        $path = '/broadcasts/' . $this->uuid($id, 'id') . '/duplicate';
        return $this->request('duplicateBroadcast', 'POST', $path, new \stdClass());
    }

    public function getBroadcastAudience($id)
    {
        return $this->request('getBroadcastAudience', 'GET', '/broadcasts/' . $this->uuid($id, 'id') . '/audience');
    }

    public function previewBroadcast($id, $params = [])
    {
        $path = '/broadcasts/' . $this->uuid($id, 'id') . '/preview';
        $this->assertParams($params);
        return $this->request('previewBroadcast', 'POST', $path, $this->bodyOrEmpty($params));
    }

    public function sendBroadcastTest($id, $params)
    {
        $path = '/broadcasts/' . $this->uuid($id, 'id') . '/test';
        $this->assertParams($params, ['to']);
        return $this->request('sendBroadcastTest', 'POST', $path, $params);
    }

    public function sendBroadcast($id, $params = [])
    {
        $path = '/broadcasts/' . $this->uuid($id, 'id') . '/send';
        $this->assertParams($params);
        return $this->request('sendBroadcast', 'POST', $path, $this->bodyOrEmpty($params));
    }

    public function cancelBroadcast($id)
    {
        $path = '/broadcasts/' . $this->uuid($id, 'id') . '/cancel';
        return $this->request('cancelBroadcast', 'POST', $path, new \stdClass());
    }

    public function listBroadcastRecipients($id, $type, $params = [])
    {
        $path = '/broadcasts/' . $this->uuid($id, 'id') . '/recipients';
        if (!is_string($type) || $type === '') {
            throw new PauboxMarketingException("type is required.");
        }
        if (is_array($params) && array_key_exists('type', $params)) {
            throw new PauboxMarketingException("type is a positional argument, not a params key.");
        }
        $query = $this->buildQuery(
            is_array($params) ? array_merge(['type' => $type], $params) : $params,
            array_merge(['type', 'email', 'bounce_type', 'url'], self::PAGING_KEYS)
        );
        return $this->request('listBroadcastRecipients', 'GET', $path . $query);
    }

    public function listBroadcastClickedLinks($id, $params = [])
    {
        $path = '/broadcasts/' . $this->uuid($id, 'id') . '/clicked-links';
        return $this->request('listBroadcastClickedLinks', 'GET', $path . $this->buildQuery($params, self::PAGING_KEYS));
    }

    public function listAutomations($params = [])
    {
        $query = $this->buildQuery($params, array_merge(['status'], self::PAGING_KEYS));
        return $this->request('listAutomations', 'GET', '/automations' . $query);
    }

    public function createAutomation($params)
    {
        $this->assertParams($params, ['name']);
        return $this->request('createAutomation', 'POST', '/automations', $params);
    }

    public function getAutomationMetrics($params = [])
    {
        $query = $this->buildQuery($params, [
            'start_date', 'end_date', 'timezone', 'granularity', 'metrics', 'dimensions', 'automation_id',
        ]);
        return $this->request('getAutomationMetrics', 'GET', '/automations/metrics' . $query);
    }

    public function getAutomation($id)
    {
        return $this->request('getAutomation', 'GET', '/automations/' . $this->uuid($id, 'id'));
    }

    public function updateAutomation($id, $params)
    {
        $path = '/automations/' . $this->uuid($id, 'id');
        $this->assertNonEmptyParams($params);
        return $this->request('updateAutomation', 'PATCH', $path, $params);
    }

    public function deleteAutomation($id)
    {
        return $this->request('deleteAutomation', 'DELETE', '/automations/' . $this->uuid($id, 'id'));
    }

    public function duplicateAutomation($id)
    {
        $path = '/automations/' . $this->uuid($id, 'id') . '/duplicate';
        return $this->request('duplicateAutomation', 'POST', $path, new \stdClass());
    }

    public function stopAutomation($id, $params = [])
    {
        $path = '/automations/' . $this->uuid($id, 'id') . '/stop';
        $this->assertParams($params);
        return $this->request('stopAutomation', 'POST', $path, $this->bodyOrEmpty($params));
    }

    public function listAutomationRuns($id, $params = [])
    {
        $path = '/automations/' . $this->uuid($id, 'id') . '/runs';
        $query = $this->buildQuery($params, array_merge(['status', 'contact_id'], self::PAGING_KEYS));
        return $this->request('listAutomationRuns', 'GET', $path . $query);
    }

    public function getAutomationRun($id, $runId)
    {
        $path = '/automations/' . $this->uuid($id, 'id') . '/runs/' . $this->uuid($runId, 'runId');
        return $this->request('getAutomationRun', 'GET', $path);
    }

    public function listExports($params = [])
    {
        return $this->request('listExports', 'GET', '/exports' . $this->buildQuery($params, self::PAGING_KEYS));
    }

    public function createExport($params)
    {
        $this->assertParams($params, ['type']);
        return $this->request('createExport', 'POST', '/exports', $params);
    }

    public function getExport($id)
    {
        return $this->request('getExport', 'GET', '/exports/' . $this->uuid($id, 'id'));
    }

    public function listAuditLog($params = [])
    {
        $query = $this->buildQuery($params, array_merge([
            'actor_type', 'actor_id', 'action', 'resource_type', 'resource_id', 'resource_name', 'start_date', 'end_date',
        ], self::PAGING_KEYS));
        return $this->request('listAuditLog', 'GET', '/audit-log' . $query);
    }

    public function getSettings()
    {
        return $this->request('getSettings', 'GET', '/settings');
    }

    public function updateSettings($params)
    {
        $this->assertNonEmptyParams($params);
        return $this->request('updateSettings', 'PATCH', '/settings', $params);
    }

    public function listTemplates($params = [])
    {
        $query = $this->buildQuery($params, array_merge(['folder_id'], self::PAGING_KEYS));
        return $this->request('listTemplates', 'GET', '/templates' . $query);
    }

    public function createTemplate($params)
    {
        $this->assertParams($params, ['name', 'html']);
        return $this->request('createTemplate', 'POST', '/templates', $params);
    }

    public function getTemplate($template)
    {
        return $this->request('getTemplate', 'GET', '/templates/' . $this->segment($template, 'template'));
    }

    public function updateTemplate($template, $params)
    {
        $path = '/templates/' . $this->segment($template, 'template');
        $this->assertNonEmptyParams($params);
        return $this->request('updateTemplate', 'PATCH', $path, $params);
    }

    public function deleteTemplate($template)
    {
        return $this->request('deleteTemplate', 'DELETE', '/templates/' . $this->segment($template, 'template'));
    }

    public function publishTemplate($template)
    {
        $path = '/templates/' . $this->segment($template, 'template') . '/publish';
        return $this->request('publishTemplate', 'POST', $path, new \stdClass());
    }

    public function duplicateTemplate($template)
    {
        $path = '/templates/' . $this->segment($template, 'template') . '/duplicate';
        return $this->request('duplicateTemplate', 'POST', $path, new \stdClass());
    }

    public function renderTemplate($template, $params = [])
    {
        $path = '/templates/' . $this->segment($template, 'template') . '/render';
        $this->assertParams($params);
        return $this->request('renderTemplate', 'POST', $path, $this->bodyOrEmpty($params));
    }

    public function revertTemplate($template, $params)
    {
        $path = '/templates/' . $this->segment($template, 'template') . '/revert';
        $this->assertParams($params, ['version_id']);
        return $this->request('revertTemplate', 'POST', $path, $params);
    }

    public function listTemplateVersions($template, $params = [])
    {
        $path = '/templates/' . $this->segment($template, 'template') . '/versions';
        return $this->request('listTemplateVersions', 'GET', $path . $this->buildQuery($params, self::PAGING_KEYS));
    }

    public function getTemplateVersion($template, $versionId)
    {
        $path = '/templates/' . $this->segment($template, 'template') . '/versions/' . $this->uuid($versionId, 'versionId');
        return $this->request('getTemplateVersion', 'GET', $path);
    }

    public function listTemplateFolders($params = [])
    {
        return $this->request('listTemplateFolders', 'GET', '/template-folders' . $this->buildQuery($params, self::PAGING_KEYS));
    }

    public function createTemplateFolder($params)
    {
        $this->assertParams($params, ['name']);
        return $this->request('createTemplateFolder', 'POST', '/template-folders', $params);
    }

    public function getTemplateFolder($id)
    {
        return $this->request('getTemplateFolder', 'GET', '/template-folders/' . $this->uuid($id, 'id'));
    }

    public function updateTemplateFolder($id, $params)
    {
        $path = '/template-folders/' . $this->uuid($id, 'id');
        $this->assertParams($params, ['name']);
        return $this->request('updateTemplateFolder', 'PATCH', $path, $params);
    }

    public function deleteTemplateFolder($id)
    {
        return $this->request('deleteTemplateFolder', 'DELETE', '/template-folders/' . $this->uuid($id, 'id'));
    }

    public function listSuppressions($params = [])
    {
        $query = $this->buildQuery($params, array_merge(['origin', 'reason'], self::PAGING_KEYS));
        return $this->request('listSuppressions', 'GET', '/suppressions' . $query);
    }

    public function createSuppression($params)
    {
        $this->assertParams($params, ['email']);
        return $this->request('createSuppression', 'POST', '/suppressions', $params);
    }

    public function getSuppression($suppression)
    {
        return $this->request('getSuppression', 'GET', '/suppressions/' . $this->segment($suppression, 'suppression'));
    }

    public function deleteSuppression($suppression)
    {
        return $this->request('deleteSuppression', 'DELETE', '/suppressions/' . $this->segment($suppression, 'suppression'));
    }

    public function addSuppressions($params)
    {
        $this->assertParams($params, ['emails']);
        return $this->request('addSuppressions', 'POST', '/suppressions/batch/add', $params);
    }

    public function removeSuppressions($params)
    {
        $this->assertParams($params);
        $hasEmails = isset($params['emails']);
        $hasIds = isset($params['ids']);
        if ($hasEmails === $hasIds) {
            throw new PauboxMarketingException("params must contain exactly one of emails or ids.");
        }
        return $this->request('removeSuppressions', 'POST', '/suppressions/batch/remove', $params);
    }

    protected function apiHelper()
    {
        return new Service\ApiHelper();
    }

    private function getAuthHeader()
    {
        if (empty($this->apiKey)) {
            throw new PauboxMarketingException(
                "An API key is required. Pass it to the PauboxMarketing constructor "
                . "or set the PAUBOX_API_KEY environment variable."
            );
        }
        return "Bearer " . $this->apiKey;
    }

    private function uuid($value, $paramName)
    {
        if (!is_string($value) || !preg_match(self::UUID_PATTERN, $value)) {
            throw new PauboxMarketingException("$paramName must be a UUID string.");
        }
        return $value;
    }

    private function segment($value, $paramName)
    {
        if (!is_string($value) || $value === '' || $value === '.' || $value === '..') {
            throw new PauboxMarketingException("$paramName must be a non-empty string.");
        }
        return rawurlencode($value);
    }

    private function assertParams($params, $requiredKeys = [])
    {
        if (!is_array($params)) {
            throw new PauboxMarketingException("params must be an array.");
        }
        foreach ($requiredKeys as $key) {
            if (!array_key_exists($key, $params)) {
                throw new PauboxMarketingException("$key is required.");
            }
        }
    }

    private function assertKnownKeys($params, $allowedKeys)
    {
        foreach (array_keys($params) as $key) {
            if (!in_array($key, $allowedKeys, true)) {
                throw new \InvalidArgumentException("Unknown parameter '$key'. Allowed: " . implode(', ', $allowedKeys) . ".");
            }
        }
    }

    private function assertNonEmptyParams($params)
    {
        if (!is_array($params) || empty($params)) {
            throw new PauboxMarketingException("params must be a non-empty array.");
        }
    }

    private function bodyOrEmpty($params)
    {
        return empty($params) ? new \stdClass() : $params;
    }

    private function buildQuery($params, $allowedKeys)
    {
        if (!is_array($params)) {
            throw new PauboxMarketingException("params must be an array.");
        }
        $this->assertKnownKeys($params, $allowedKeys);

        $query = [];
        foreach ($allowedKeys as $key) {
            if (!array_key_exists($key, $params) || is_null($params[$key])) {
                continue;
            }
            $value = $params[$key];
            if (is_array($value)) {
                $value = implode(',', $value);
            } elseif (is_bool($value)) {
                $value = $value ? 'true' : 'false';
            }
            $query[$key] = $value;
        }

        return empty($query) ? '' : '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    private function request($operation, $verb, $path, $body = null)
    {
        $url = $this->baseUrl . $path;
        $auth = $this->getAuthHeader();
        $api = $this->apiHelper();

        try {
            switch ($verb) {
                case 'GET':
                    $response = $api->callToAPIByGetWithResponse($url, $auth);
                    break;
                case 'POST':
                    $response = $api->callToAPIByPostWithResponse($url, $auth, $body);
                    break;
                case 'PATCH':
                    $response = $api->callToAPIByPatchWithResponse($url, $auth, $body);
                    break;
                default:
                    $response = $api->callToAPIByDeleteWithResponse($url, $auth);
            }
        } catch (\Httpful\Exception\ConnectionErrorException $e) {
            throw new PauboxMarketingException("$operation failed: " . $e->getMessage(), null, $url, null, null, $e);
        }

        return $this->handleResponse($operation, $url, $response);
    }

    private function handleResponse($operation, $url, $response)
    {
        $status = isset($response->code) ? $response->code : null;
        $body = isset($response->raw_body) ? $response->raw_body : null;
        $decoded = is_string($body) && $body !== '' ? json_decode($body) : null;

        if (!is_int($status) || $status < 200 || $status >= 300) {
            $name = isset($decoded->name) && is_string($decoded->name) ? $decoded->name : null;
            $message = isset($decoded->message) && is_string($decoded->message) ? $decoded->message : null;
            $first = isset($decoded->errors) && is_array($decoded->errors) && isset($decoded->errors[0])
                && is_object($decoded->errors[0]) ? $decoded->errors[0] : null;
            if (is_null($name) && !is_null($first) && isset($first->title) && is_string($first->title)) {
                $name = $first->title;
            }
            if (is_null($message) && !is_null($first) && isset($first->details) && is_string($first->details)) {
                $message = $first->details;
            }
            $detail = '';
            if (!is_null($name)) {
                $detail .= ' ' . $name;
            }
            if (!is_null($message)) {
                $detail .= ': ' . $message;
            }
            throw new PauboxMarketingException(
                "$operation failed: HTTP " . ($status === null ? 'unknown' : $status) . $detail,
                $status,
                $url,
                $body,
                $name
            );
        }

        if (is_null($decoded)) {
            throw new PauboxMarketingException(
                "$operation returned a response that is not valid JSON.",
                $status,
                $url,
                $body
            );
        }

        return $decoded;
    }
}
?>
