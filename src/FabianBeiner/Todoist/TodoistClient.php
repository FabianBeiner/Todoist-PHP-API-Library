<?php

/**
 * Todoist-PHP-API-Library
 * A PHP client library that provides a native interface to the official Todoist API.
 *
 * @author  Fabian Beiner <fb@fabianbeiner.de>
 * @license https://opensource.org/licenses/MIT MIT
 *
 * @version 3.0.1 <2026-12-01>
 *
 * @see     https://github.com/FabianBeiner/Todoist-PHP-API-Library
 */

namespace FabianBeiner\Todoist;

use GuzzleHttp\Client as GuzzleClient;

/**
 * Class TodoistClient.
 */
class TodoistClient extends GuzzleClient
{
    /*
     * Use Traits.
     */
    use TodoistCommentsTrait;
    use TodoistHelpers;
    use TodoistLabelsTrait;
    use TodoistProjectsTrait;
    use TodoistSectionsTrait;
    use TodoistTasksTrait;

    /**
     * @var string URL of the Todoist API.
     */
    protected string $restApiUrl = 'https://api.todoist.com/api/v1/';

    /**
     * @var string 2-letter code that specifies the language for due_string parameters.
     */
    protected string $defaultInputLanguage = 'en';

    /**
     * @var array All valid languages.
     */
    protected array $validLanguages = [
        'cs',
        'da',
        'de',
        'en',
        'es',
        'fi',
        'fr',
        'it',
        'ja',
        'ko',
        'nb',
        'nl',
        'pl',
        'pt',
        'pt_BR',
        'ru',
        'sv',
        'tr',
        'zh',
        'zh_CN',
        'zh_TW',
    ];

    /**
     * TodoistClient constructor.
     *
     * @param string $apiToken     API token to access the Todoist API.
     * @param string $languageCode 2-letter code that specifies the language for due_string parameters.
     * @param array  $guzzleConf   Configuration to be passed to Guzzle client.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     */
    public function __construct(string $apiToken, string $languageCode = 'en', array $guzzleConf = [])
    {
        $apiToken = trim($apiToken);
        if ($apiToken === '' || preg_match('/[\x00-\x1F\x7F]/', $apiToken) === 1) {
            throw new TodoistException('The provided API token is invalid.');
        }

        $languageCode = trim($languageCode);
        foreach ($this->validLanguages as $validLanguage) {
            if (strcasecmp($validLanguage, $languageCode) === 0) {
                $this->defaultInputLanguage = $validLanguage;
                break;
            }
        }

        $defaults = [
            'headers'         => [
                'Accept-Encoding' => 'gzip',
            ],
            'http_errors'     => false,
            'timeout'         => 15, // Time to execute something at the API.
            'connect_timeout' => 15, // Time to connect to the API.
        ];

        $config                             = array_replace_recursive($defaults, $guzzleConf);
        foreach (array_keys($config['headers']) as $headerName) {
            if (strcasecmp((string) $headerName, 'Authorization') === 0) {
                unset($config['headers'][$headerName]);
            }
        }

        $config['base_uri']                 = $this->restApiUrl;
        $config['headers']['Authorization'] = sprintf('Bearer %s', $apiToken);

        parent::__construct($config);
    }
}
