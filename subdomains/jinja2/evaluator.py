import sys
import base64
from jinja2 import Environment

def eval_jinja2(template_str):
    try:
        env = Environment()
        template = env.from_string(template_str)
        context = {
            'customer': {
                'name': 'Alex Mercer',
                'first_name': 'Alex',
                'last_name': 'Mercer',
                'email': 'alex.mercer@enterprise.internal',
                'company': 'Nexus Technologies Inc.',
                'tier': 'Enterprise Elite',
                'balance': '$4,280.00'
            },
            'order': {
                'reference_id': 'ORD-89412-X',
                'date': 'November 24, 2026',
                'item_name': 'Enterprise Cloud Defense Suite (Annual)',
                'items_count': 3,
                'subtotal': '$1,200.00',
                'tax': '$96.00',
                'total_amount': '$1,296.00',
                'payment_method': 'MasterCard •••• 4092',
                'status': 'Paid & Confirmed'
            },
            'company': {
                'name': 'SendFlow Technologies',
                'domain': 'sendflow.io',
                'support_email': 'support@sendflow.io',
                'address': '500 Howard Street, Suite 400, San Francisco, CA'
            },
            'ticket': {
                'id': 'TKT-55219',
                'subject': 'API Webhook retry timeout',
                'priority': 'High',
                'status': 'Resolved'
            },
            'config': {
                'ENV': 'production',
                'MAIL_SERVER': 'smtp.sendflow-internal.net',
                'MAIL_PORT': 587,
                'API_VERSION': 'v2.8.4-stable',
                'FLAG': 'FLAG{j1nj42_s3rv3r_s1d3_t3mpl4t3_1nj3ct10n_m4st3r}'
            }
        }
        return template.render(**context)
    except Exception as e:
        return f"Template Render Error: {e}"

if __name__ == '__main__':
    b64_in = sys.argv[1] if len(sys.argv) > 1 else ''
    try:
        raw = base64.b64decode(b64_in).decode('utf-8')
        sys.stdout.write(eval_jinja2(raw))
    except Exception as e:
        sys.stdout.write(f"Payload Decode Error: {e}")
