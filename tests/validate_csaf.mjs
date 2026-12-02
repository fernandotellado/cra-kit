import validate from '@secvisogram/csaf-validator-lib/validate.js'
import * as extended from '@secvisogram/csaf-validator-lib/extended.js'
import { readFileSync } from 'node:fs'
for (const f of process.argv.slice(2)) {
  const doc = JSON.parse(readFileSync(f, 'utf8'))
  const r = await validate(Object.values(extended), doc)
  console.log(f.split('/').pop(), r.isValid ? 'VALID' : 'INVALID')
  if (!r.isValid) process.exitCode = 1
  for (const t of r.tests) {
    for (const e of t.errors) console.log('  ERROR', t.name, e.instancePath, e.message)
    for (const w of t.warnings) console.log('  WARN ', t.name, w.instancePath, w.message)
  }
}
