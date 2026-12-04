import { describe, expect, it } from 'vitest'
import vectors from './requirements-vectors.json'
import { normaliseServices, schema, validate } from '../src/schema/engine'

type Vector = { name: string; services: unknown; primary?: unknown; answers: Record<string, unknown>; expect: Record<string, unknown> }

describe('shared questionnaire vectors (same file as tests/requirements_vectors.php)', () => {
  for (const c of vectors as Vector[]) {
    it(c.name, () => {
      const [walk, primary, err] = normaliseServices(c.services, c.primary ?? null)
      const got: Record<string, unknown> = { walk, primary, servicesError: err }
      if (!err) {
        const v = validate(walk, c.answers)
        Object.assign(got, { answers: v.answers, errors: v.errors, sections: v.sections, dropped: v.dropped })
      }
      expect(got).toEqual(c.expect)
      // key order matters for the review screen and the CRM display
      if (!err) expect(Object.keys(got.answers as object)).toEqual(Object.keys(c.expect.answers as object))
    })
  }
})

describe('schema contract', () => {
  it('has the six services plus an exclusive help path', () => {
    expect(schema.services.map((s) => s.id)).toEqual(['web', 'crm', 'ai_agents', 'consulting', 'cybersecurity', 'cloud_devops'])
    expect(schema.help.exclusive).toBe(true)
  })
  it('every rule refers only to earlier fields (single forward pass)', () => {
    const seen = new Set<string>()
    const refs = (r: unknown): string[] => {
      if (!r || typeof r !== 'object') return []
      const o = r as Record<string, unknown>
      if (Array.isArray(o.all)) return o.all.flatMap(refs)
      if (Array.isArray(o.any)) return o.any.flatMap(refs)
      return typeof o.f === 'string' ? [o.f] : []
    }
    const order = [...schema.services.flatMap((s) => s.sections), ...schema.help.sections, ...schema.shared]
    for (const sid of order) {
      const sec = schema.sections[sid]
      for (const k of refs(sec.when)) expect(seen.has(k), `${sid} -> ${k}`).toBe(true)
      for (const f of sec.fields) {
        for (const k of [...refs(f.when), ...(f.options ?? []).flatMap((o) => refs(o.when)), ...(f.gte ? [f.gte] : [])]) expect(seen.has(k), `${f.key} -> ${k}`).toBe(true)
        seen.add(f.key)
      }
    }
  })
  it('cybersecurity never asks for targets, credentials or logs', () => {
    const keys = schema.services.find((s) => s.id === 'cybersecurity')!.sections.flatMap((id) => schema.sections[id].fields)
    const text = JSON.stringify(keys).toLowerCase()
    for (const bad of ['password', 'credential', 'ip address', 'api key', 'paste your logs', 'target list']) expect(text.includes(bad) && !text.includes(`do not share ${bad}`) && !text.includes(`don't share`), bad).toBe(false)
  })
})
