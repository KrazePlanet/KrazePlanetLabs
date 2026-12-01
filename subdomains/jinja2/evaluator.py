import sys
import json
import base64
from jinja2 import Environment


DEFAULT_CONTEXT = {
    'customer': {
        'id': 'cus_948102',
        'name': 'David Kowalski',
        'first_name': 'David',
        'last_name': 'Kowalski',
        'email': 'david.kowalski@briarwoodlogistics.com',
        'company': 'Briarwood Logistics',
        'tier': 'Business',
        'balance': '$2,450.00',
        'role': 'Operations Manager'
    },
    'order': {
        'reference_id': 'INV-2026-4819',
        'date': 'Nov 30, 2026',
        'item_name': 'Northstar Payroll Business (45 seats)',
        'items_count': 45,
        'subtotal': '$1,125.00',
        'tax': '$90.00',
        'total_amount': '$1,215.00',
        'payment_method': 'Visa •••• 4242',
        'status': 'Paid'
    },
    'company': {
        'name': 'Northstar Payroll',
        'domain': 'northstarpayroll.com',
        'support_email': 'support@northstarpayroll.com',
        'address': '210 Congress Ave, Suite 1400, Austin, TX 78701'
    },
    'ticket': {
        'id': 'TKT-55219',
        'subject': 'W-2 export formatting question',
        'priority': 'Normal',
        'status': 'Resolved'
    },
    'auth': {
        'ip_address': '198.51.100.42',
        'location': 'Chicago, IL, US',
        'device': 'Chrome 131 on macOS',
        'reset_code': '849-210',
        'expires_in': '15 minutes'
    },
    'config': {
        'ENV': 'production',
        'MAIL_SERVER': 'smtp.sendflow-internal.net',
        'MAIL_PORT': 587,
        'API_VERSION': 'v2.8.4-stable',
        'REGION': 'us-west-2',
        'FLAG': 'FLAG{j1nj42_s3rv3r_s1d3_t3mpl4t3_1nj3ct10n_m4st3r}'
    }
}


def eval_jinja2(template_str, custom_context=None):
    try:
        env = Environment()
        template = env.from_string(template_str)
        context = {k: (dict(v) if isinstance(v, dict) else v) for k, v in DEFAULT_CONTEXT.items()}
        if isinstance(custom_context, dict):
            for key, val in custom_context.items():
                if key in context and isinstance(context[key], dict) and isinstance(val, dict):
                    context[key].update(val)
                elif key != 'config':
                    context[key] = val
        return template.render(**context)
    except Exception as e:
        return f"Template Render Error: {type(e).__name__}: {e}"


if __name__ == '__main__':
    b64_in = sys.argv[1] if len(sys.argv) > 1 else ''
    try:
        raw = base64.b64decode(b64_in).decode('utf-8')
        try:
            payload = json.loads(raw)
            if isinstance(payload, dict) and 'template' in payload:
                sys.stdout.write(eval_jinja2(payload['template'], payload.get('context')))
            else:
                sys.stdout.write(eval_jinja2(raw))
        except json.JSONDecodeError:
            sys.stdout.write(eval_jinja2(raw))
    except Exception as e:
        sys.stdout.write(f"Payload Decode Error: {e}")
