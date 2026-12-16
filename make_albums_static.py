import json, os

base = os.path.dirname(os.path.abspath(__file__))
src = os.path.join(base, 'data', 'albums.json')
dst = os.path.join(base, 'data', 'albums_static.json')

with open(src, encoding='utf-8') as f:
    meta = json.load(f)

def build(section, kind):
    out = []
    for folder, m in meta.get(section, {}).items():
        d = os.path.join(base, 'images', kind, folder)
        if os.path.isdir(d):
            count = sum(1 for x in os.listdir(d)
                        if x.lower().startswith('photo') and x.lower().endswith('.jpg'))
        else:
            count = 0
            print('MISSING FOLDER:', d)
        item = dict(m)
        item['folder'] = folder
        item['count'] = count
        item.setdefault('order', 999)
        out.append(item)
    out.sort(key=lambda x: (x['order'], x['folder'].lower()))
    return out

result = {'projects': build('projects', 'projects'),
          'gallery': build('gallery', 'gallery')}

with open(dst, 'w', encoding='utf-8') as f:
    json.dump(result, f, ensure_ascii=False, indent=2)

print('Done: data/albums_static.json')