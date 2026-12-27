# Included in every lab server block of default.conf: only signed-in students get
# in. "auth_request /_kp_gate" itself is set once for all blocks in default.conf.
error_page 401 = @kp_login;   # only the gate's own 401; a lab's 401 passes unchanged

location = /_kp_gate {
    internal;
    auth_request off;
    set $kp_gate http://platform:8080/sso/lab-check.php;
    proxy_pass $kp_gate;
    proxy_method GET;
    # Nothing the student sends to the lab goes to the main site.
    proxy_pass_request_body off;
    proxy_pass_request_headers off;
    proxy_set_header Connection "";
    proxy_set_header Host platform;
    proxy_set_header Cookie "kp_lab=$kp_pass";
    proxy_set_header X-KP-Client-IP $remote_addr;
    proxy_set_header X-KP-Fetch-Mode $kp_fetch_mode;

    proxy_cache kp_gate;
    proxy_cache_key "$kp_pass|$remote_addr|$kp_fetch_mode";
    proxy_cache_valid 204 30s;
    proxy_ignore_headers Cache-Control Expires Set-Cookie Vary;
    proxy_cache_use_stale error timeout http_500 http_502 http_503;
}

location @kp_login {
    auth_request off;
    # Without no-store Cloudflare would keep this redirect for .js and .css files.
    add_header Cache-Control "no-store" always;
    # Straight to the login server: each extra redirect costs students about half a second.
    return 302 $kp_login/open.php?client_id=$kp_client&to=$kp_proto://$http_host$request_uri;
}