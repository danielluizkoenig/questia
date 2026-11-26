<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace tool_questia\ai;

use core_ai\aiactions\generate_text;
use GuzzleHttp\Psr7\Uri;
use Psr\Http\Message\UriInterface;

/**
 * Text generation processor for the question import tool.
 *
 * Reuses the aiprovider_openai processor (credentials, organisation, rate limits, HTTP client)
 * without depending on the "Generate text" action being enabled in the provider:
 * - the model and endpoint come from the provider action settings when present, with defaults otherwise;
 * - the system instruction is the GIFT conversion prompt of this plugin.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process_generate_text extends \aiprovider_openai\process_generate_text {

    /** @var string Default model when the provider has none configured. */
    public const DEFAULT_MODEL = 'gpt-4o';

    /** @var string Default chat completions endpoint. */
    public const DEFAULT_ENDPOINT = 'https://api.openai.com/v1/chat/completions';

    /**
     * Constructor.
     *
     * @param \aiprovider_openai\provider $provider The OpenAI provider.
     * @param generate_text $action The configured action.
     * @param string $systemprompt GIFT conversion instructions sent as the system message.
     */
    public function __construct(
        \aiprovider_openai\provider $provider,
        generate_text $action,
        /** @var string GIFT conversion instructions. */
        protected string $systemprompt,
    ) {
        parent::__construct($provider, $action);
    }

    /**
     * Get the model configured in the provider, or the default.
     *
     * @return string
     */
    public static function get_configured_model(): string {
        return (string) (get_config('aiprovider_openai', 'action_generate_text_model') ?: self::DEFAULT_MODEL);
    }

    /**
     * Get the endpoint configured in the provider, or the default.
     *
     * @return string
     */
    public static function get_configured_endpoint(): string {
        return (string) (get_config('aiprovider_openai', 'action_generate_text_endpoint') ?: self::DEFAULT_ENDPOINT);
    }

    #[\Override]
    protected function get_endpoint(): UriInterface {
        return new Uri(self::get_configured_endpoint());
    }

    #[\Override]
    protected function get_model(): string {
        return self::get_configured_model();
    }

    #[\Override]
    protected function get_system_instruction(): string {
        return $this->systemprompt;
    }
}
