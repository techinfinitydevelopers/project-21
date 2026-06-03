<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap" id="claudewp-wrap">

  <h1>🤖 ClaudeWP Bridge <span style="font-size:13px;font-weight:400;color:#999">v<?php echo esc_html( CLAUDEWP_VERSION ); ?></span></h1>
  <p class="description">Full REST API access for Claude Code.</p>
  <p><strong>Base URL:</strong> <code id="cwp-base"><?php echo esc_url( $base ); ?></code>
     <button class="button button-small" onclick="navigator.clipboard.writeText(document.getElementById('cwp-base').textContent)">Copy</button>
  </p>

  <hr/>

  <form method="post">
    <?php wp_nonce_field( 'claudewp_settings' ); ?>
    <h2>Authentication</h2>
    <table class="form-table">
      <tr>
        <th scope="row"><label for="cwp-token">API Token</label></th>
        <td>
          <div style="display:flex;gap:8px;align-items:center">
            <input type="text" name="claudewp_api_token" id="cwp-token"
                   value="<?php echo esc_attr( $token ); ?>"
                   class="regular-text code" style="font-family:monospace" />
            <button type="button" class="button"
                    onclick="navigator.clipboard.writeText(document.getElementById('cwp-token').value);this.textContent='Copied!'">
              Copy
            </button>
          </div>
          <p class="description">
            Send as: <code>Authorization: Bearer <?php echo esc_html( $token ?: 'YOUR_TOKEN' ); ?></code>
          </p>
        </td>
      </tr>
      <tr>
        <th scope="row">Enable Logging</th>
        <td>
          <label>
            <input type="checkbox" name="claudewp_log_enabled" value="1"
                   <?php checked( $logging, 1 ); ?> />
            Log API requests to database
          </label>
        </td>
      </tr>
    </table>

    <p class="submit">
      <input type="submit" name="claudewp_save" class="button-primary" value="Save Settings" />
      &nbsp;
      <input type="submit" name="claudewp_regen" class="button button-secondary" value="Regenerate Token"
             onclick="return confirm('Regenerate token? Your Claude Code connection will break until you update the token there.')" />
    </p>
  </form>

  <hr/>
  <h2>Quick Reference</h2>
  <table class="widefat striped" style="max-width:800px">
    <thead>
      <tr><th>Category</th><th>Endpoint</th><th>Method</th><th>Key Params</th></tr>
    </thead>
    <tbody>
      <?php
      $endpoints = [
        [ 'Status',      '/status',                'GET',    '—' ],
        [ 'Files',       '/files/list',            'GET',    'path' ],
        [ 'Files',       '/files/read',            'GET',    'path' ],
        [ 'Files',       '/files/write',           'POST',   'path, content' ],
        [ 'Files',       '/files/delete',          'DELETE', 'path' ],
        [ 'Files',       '/files/upload',          'POST',   'path, base64' ],
        [ 'Database',    '/db/query',              'POST',   'sql' ],
        [ 'Database',    '/db/tables',             'GET',    '—' ],
        [ 'Database',    '/db/describe',           'GET',    'table' ],
        [ 'Database',    '/db/export',             'GET',    'table, limit' ],
        [ 'Options',     '/options/get',           'GET',    'key' ],
        [ 'Options',     '/options/set',           'POST',   'key, value' ],
        [ 'Options',     '/options/list',          'GET',    'search, limit' ],
        [ 'Posts',       '/posts/list',            'GET',    'post_type, status, search' ],
        [ 'Posts',       '/posts/create',          'POST',   'title, content, status' ],
        [ 'Posts',       '/posts/update',          'POST',   'id, title, content' ],
        [ 'Elementor',   '/elementor/get',         'GET',    'post_id' ],
        [ 'Elementor',   '/elementor/set',         'POST',   'post_id, data' ],
        [ 'Elementor',   '/elementor/build',       'POST',   'title, sections[]' ],
        [ 'Elementor',   '/elementor/flush',       'POST',   '—' ],
        [ 'Themes',      '/themes/list',           'GET',    '—' ],
        [ 'Themes',      '/themes/activate',       'POST',   'stylesheet' ],
        [ 'Plugins',     '/plugins/list',          'GET',    '—' ],
        [ 'Plugins',     '/plugins/install',       'POST',   'slug' ],
        [ 'Plugins',     '/plugins/activate',      'POST',   'plugin' ],
        [ 'Users',       '/users/list',            'GET',    'role, search' ],
        [ 'Users',       '/users/create',          'POST',   'username, email, role' ],
        [ 'Media',       '/media/list',            'GET',    'per_page, mime_type' ],
        [ 'Media',       '/media/upload',          'POST',   'filename, base64' ],
        [ 'Menus',       '/menus/list',            'GET',    '—' ],
        [ 'Taxonomies',  '/terms/list',            'GET',    'taxonomy, search' ],
        [ 'WP-CLI',      '/cli/run',               'POST',   'command' ],
        [ 'Server',      '/server/info',           'GET',    '—' ],
        [ 'Server',      '/server/cron',           'GET',    '—' ],
        [ 'Search',      '/search',                'GET',    'query, type, limit' ],
        [ 'Settings',    '/settings/get',          'GET',    '—' ],
        [ 'Settings',    '/settings/set',          'POST',   'key, value' ],
      ];
      foreach ( $endpoints as $ep ) {
          echo '<tr><td>' . esc_html( $ep[0] ) . '</td><td><code>' . esc_html( $ep[1] ) . '</code></td><td><strong>' . esc_html( $ep[2] ) . '</strong></td><td><small>' . esc_html( $ep[3] ) . '</small></td></tr>';
      }
      ?>
    </tbody>
  </table>
  <p class="description" style="margin-top:8px">Always send <code>Authorization: Bearer YOUR_TOKEN</code> header.</p>

  <hr/>
  <h2>
    Recent Activity Log
    <?php if ( ! empty( $logs ) ) : ?>
    <form method="post" style="display:inline;margin-left:12px">
      <?php wp_nonce_field( 'claudewp_settings' ); ?>
      <button name="claudewp_clear_log" class="button button-small" onclick="return confirm('Clear all logs?')">Clear Log</button>
    </form>
    <?php endif; ?>
  </h2>

  <?php if ( empty( $logs ) ) : ?>
    <p><em>No log entries yet.</em></p>
  <?php else : ?>
  <table class="widefat striped">
    <thead><tr><th>Time</th><th>Event</th><th>Message</th><th>Context</th></tr></thead>
    <tbody>
      <?php foreach ( $logs as $log ) : ?>
      <tr>
        <td style="white-space:nowrap"><?php echo esc_html( $log['created_at'] ); ?></td>
        <td><code><?php echo esc_html( $log['event'] ); ?></code></td>
        <td><?php echo esc_html( $log['message'] ); ?></td>
        <td><small style="color:#666"><?php echo esc_html( substr( $log['context'], 0, 120 ) ); ?></small></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

</div>
