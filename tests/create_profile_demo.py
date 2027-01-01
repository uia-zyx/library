"""Create a synthetic profile in the isolated local CI app, print its test token only."""
import json
from http_smoke import registration, request

session = registration('profile@example.test', 'Анна', 'Соколова', 'Ильинична')
request('/api/updateprofile', 'POST', {
    'about_information': 'Люблю путешествовать по книжным мирам. Собираю истории о природе и людях.',
}, session, expected=204)
books = request('/api/getnewbooks')[0]['data']
request('/api/creatrCollection', 'POST', {'namecollection': 'Любимые истории', 'booksarr': json.dumps([b['id'] for b in books[:3]])}, session, expected=204)
request('/api/getawards', token=session)
print(session)
