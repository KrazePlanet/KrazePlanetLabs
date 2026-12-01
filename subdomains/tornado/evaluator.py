import sys
import json
import base64
from tornado.template import Template

DEFAULT_CONTEXT = {
    'page': {
        'slug': 'home',
        'title': 'Redwood Engineering Wiki',
        'space': 'Engineering',
        'author': 'Rachel Kim',
        'updated': 'Nov 28, 2026',
        'revision': 'r14'
    },
    'wiki': {
        'name': 'DevWiki',
        'org': 'Redwood Software',
        'space': 'Engineering',
        'title': 'Redwood Engineering Wiki',
        'version': 'r14',
        'last_updated': 'Nov 28, 2026'
    },
    'user': {
        'name': 'David Miller',
        'username': 'dmiller',
        'email': 'dmiller@redwood.internal',
        'role': 'Infrastructure Engineer',
        'team': 'Platform Engineering'
    },
    'author': {
        'name': 'Rachel Kim',
        'email': 'rkim@redwood.internal',
        'role': 'Staff Software Engineer',
        'team': 'Platform Engineering'
    },
    'site': {
        'name': 'Redwood Engineering',
        'domain': 'wiki.redwood.internal',
        'env': 'internal-prod',
        'branch': 'main'
    },
    'config': {
        'ENV': 'production',
        'WIKI_HOST': 'wiki.redwood.internal',
        'GIT_REMOTE': 'git@git.redwood.internal:eng/wiki.git',
        'REGION': 'us-east-1'
    }
}


def eval_tornado(template_str, custom_context=None):
    try:
        t = Template(template_str, autoescape=None)
        context = {k: (dict(v) if isinstance(v, dict) else v) for k, v in DEFAULT_CONTEXT.items()}
        if isinstance(custom_context, dict):
            for key, val in custom_context.items():
                if key in context and isinstance(context[key], dict) and isinstance(val, dict):
                    context[key].update(val)
                elif key != 'config':
                    context[key] = val
        res = t.generate(**context)
        return res.decode('utf-8', errors='ignore')
    except Exception as e:
        return f"Template error ({type(e).__name__}): {e}"


if __name__ == '__main__':
    b64_in = sys.argv[1] if len(sys.argv) > 1 else ''
    try:
        raw = base64.b64decode(b64_in).decode('utf-8')
        try:
            payload = json.loads(raw)
            if isinstance(payload, dict) and 'template' in payload:
                sys.stdout.write(eval_tornado(payload['template'], payload.get('context')))
            else:
                sys.stdout.write(eval_tornado(raw))
        except json.JSONDecodeError:
            sys.stdout.write(eval_tornado(raw))
    except Exception as e:
        sys.stdout.write(f"Decode error: {e}")
