import sys, json, glob
from cyclonedx.validation.json import JsonStrictValidator
from cyclonedx.schema import SchemaVersion
from spdx_tools.spdx.parser.parse_anything import parse_file
from spdx_tools.spdx.validation.document_validator import validate_full_spdx_document
v = JsonStrictValidator(SchemaVersion.V1_6)
ok = True
for f in sorted(glob.glob(sys.argv[1] + '/*.cdx.json')):
    err = v.validate_str(open(f).read())
    print('CDX ', f.split('/')[-1], 'OK' if err is None else 'ERROR: ' + str(err)[:500])
    ok = ok and err is None
for f in sorted(glob.glob(sys.argv[1] + '/*.spdx.json')):
    doc = parse_file(f)
    msgs = validate_full_spdx_document(doc)
    print('SPDX', f.split('/')[-1], 'OK' if not msgs else 'ERRORS: ' + '; '.join(m.validation_message for m in msgs[:5]))
    ok = ok and not msgs
sys.exit(0 if ok else 1)
