import { describe, expect, it } from 'vitest'
import { actionColor, computeBrandTokens, contrastWithWhite, passesAaOnWhite } from './brandColors'

describe('brandColors', () => {
  it('derives action from accent when it passes on white', () => {
    expect(actionColor('#0c2c58', '#34841c', { primary: '#0c2c58', accent: '#34841c' })).toBe('#34841c')
  })

  it('falls back to primary for buttons when accent is too light', () => {
    const action = actionColor('#0c2c58', '#dab658', { primary: '#0c2c58', accent: '#dab658' })
    expect(passesAaOnWhite(action)).toBe(true)
    expect(action.toLowerCase()).toBe('#0c2c58')
  })

  it('darkens unsafe accent for letter tiles', () => {
    const safe = contrastWithWhite('#dab658', '#34841c')
    expect(passesAaOnWhite(safe)).toBe(true)
    expect(safe).not.toBe('#dab658')
  })

  it('wires accent tokens from settings', () => {
    const tokens = computeBrandTokens('#0c2c58', '#dab658')
    expect(tokens.brandPrimary).toBe('#0c2c58')
    expect(tokens.brandAccent).toBe('#dab658')
    expect(tokens.accent).toBe('#0c2c58')
    expect(passesAaOnWhite(tokens.accent)).toBe(true)
  })
})