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

/**
 * Admin settings for the question import tool.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    // Add link to Question Bank plugins section (import page).
    $ADMIN->add(
        'qbanksettings',
        new admin_externalpage(
            'tool_questia',
            get_string('pluginname', 'tool_questia'),
            new moodle_url('/admin/tool/questia/index.php'),
            'tool/questia:use'
        )
    );

    $settings = new admin_settingpage(
        'tool_questia_settings',
        get_string('pluginname', 'tool_questia') . ' - ' . get_string('settings')
    );

    // AI Settings (credentials and model come from the Moodle AI provider aiprovider_openai).
    $settings->add(new admin_setting_heading(
        'tool_questia/apisettings',
        get_string('apisettings', 'tool_questia'),
        get_string('apisettings_desc', 'tool_questia', (object) [
            'providerurl' => (new moodle_url('/admin/settings.php', ['section' => 'aiprovider_openai']))->out(false),
            'providersurl' => (new moodle_url('/admin/settings.php', ['section' => 'aiprovider']))->out(false),
        ])
    ));

    $settings->add(new admin_setting_configtextarea(
        'tool_questia/systemprompt',
        get_string('systemprompt', 'tool_questia'),
        get_string('systemprompt_desc', 'tool_questia'),
        \tool_questia\services\config_service::get_default_system_prompt(),
        PARAM_RAW
    ));

    // Test connection button.
    $testbtnhtml = '<div class="form-group row">'
        . '<div class="col-sm-3"></div>'
        . '<div class="col-sm-9">'
        . '<button type="button" class="btn btn-outline-primary" id="btn-test-api-connection">'
        . '&#128268; Testar Conexão</button>'
        . '<div id="test-connection-result" class="mt-2" style="display:none;"></div>'
        . '</div></div>'
        . '<script>'
        . 'document.getElementById("btn-test-api-connection").addEventListener("click", function() {'
        . '  var btn = this;'
        . '  btn.disabled = true;'
        . '  btn.textContent = "Testando...";'
        . '  var url = M.cfg.wwwroot + "/admin/tool/questia/test_connection.php?sesskey=" + M.cfg.sesskey;'
        . '  fetch(url).then(function(r) { return r.json(); }).then(function(data) {'
        . '    var el = document.getElementById("test-connection-result");'
        . '    var html = "";'
        . '    data.tests.forEach(function(t) {'
        . '      var cls = t.status === "success" ? "success" : (t.status === "warning" ? "warning" : "danger");'
        . '      var icon = t.status === "success" ? "\\u2705" : (t.status === "warning" ? "\\u26A0\\uFE0F" : "\\u274C");'
        . '      html += "<div class=\\"alert alert-" + cls + " py-2 mb-2\\">";'
        . '      html += icon + " <strong>" + t.name + "</strong>: " + t.message;'
        . '      if (t.details) { html += "<br><small class=\\"text-muted\\">" + t.details + "</small>"; }'
        . '      html += "</div>";'
        . '    });'
        . '    el.innerHTML = html;'
        . '    el.style.display = "block";'
        . '    btn.disabled = false;'
        . '    btn.textContent = "\\u{1F50C} Testar Conexão";'
        . '  }).catch(function(e) {'
        . '    var el = document.getElementById("test-connection-result");'
        . '    el.innerHTML = "<div class=\\"alert alert-danger\\">Erro: " + e.message + "</div>";'
        . '    el.style.display = "block";'
        . '    btn.disabled = false;'
        . '    btn.textContent = "\\u{1F50C} Testar Conexão";'
        . '  });'
        . '});'
        . '</script>';

    $settings->add(new admin_setting_heading(
        'tool_questia/testconnection',
        get_string('testconnection', 'tool_questia'),
        $testbtnhtml
    ));

    $settings->add(new admin_setting_configtext(
        'tool_questia/apiretries',
        get_string('apiretries', 'tool_questia'),
        get_string('apiretries_desc', 'tool_questia'),
        3,
        PARAM_INT
    ));

    // Upload Settings.
    $settings->add(new admin_setting_heading(
        'tool_questia/uploadsettings',
        get_string('uploadsettings', 'tool_questia'),
        get_string('uploadsettings_desc', 'tool_questia')
    ));

    $settings->add(new admin_setting_configtext(
        'tool_questia/maxfilesize',
        get_string('maxfilesize', 'tool_questia'),
        get_string('maxfilesize_desc', 'tool_questia'),
        10485760, // 10MB default.
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'tool_questia/allowedtypes',
        get_string('allowedtypes', 'tool_questia'),
        get_string('allowedtypes_desc', 'tool_questia'),
        'application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        PARAM_TEXT
    ));

    // Logging Settings.
    $settings->add(new admin_setting_heading(
        'tool_questia/logsettings',
        get_string('logsettings', 'tool_questia'),
        get_string('logsettings_desc', 'tool_questia')
    ));

    $settings->add(new admin_setting_configcheckbox(
        'tool_questia/enabledetailedlog',
        get_string('enabledetailedlog', 'tool_questia'),
        get_string('enabledetailedlog_desc', 'tool_questia'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'tool_questia/debugmode',
        get_string('debugmode', 'tool_questia'),
        get_string('debugmode_desc', 'tool_questia'),
        0
    ));

    // Polling Settings.
    $settings->add(new admin_setting_heading(
        'tool_questia/pollingsettings',
        get_string('pollingsettings', 'tool_questia'),
        get_string('pollingsettings_desc', 'tool_questia')
    ));

    $settings->add(new admin_setting_configtext(
        'tool_questia/pollinginterval',
        get_string('pollinginterval', 'tool_questia'),
        get_string('pollinginterval_desc', 'tool_questia'),
        5,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'tool_questia/pollingmaxattempts',
        get_string('pollingmaxattempts', 'tool_questia'),
        get_string('pollingmaxattempts_desc', 'tool_questia'),
        60,
        PARAM_INT
    ));

    $ADMIN->add('qbanksettings', $settings);
}
