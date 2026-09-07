import {beforeEach, describe, expect, it} from 'vitest'
import {getIframeParameters} from '../../resources/js/core/iframeContext'

describe('getIframeParameters', () => {
    beforeEach(() => {
        Object.defineProperty(globalThis, 'document', {
            configurable: true,
            value: {
                referrer: 'https://portal.example.test/marketplace/app/3/?id=10&type=edit&test=Y'
            }
        })
    })

    it('returns one requested parameter', () => {
        expect(getIframeParameters('id')).toBe('10')
    })

    it('returns multiple requested parameters as an object', () => {
        expect(getIframeParameters(['id', 'type', 'mode'])).toEqual({
            id: '10',
            type: 'edit',
            mode: null
        })
    })

    it('returns null for a missing single parameter', () => {
        expect(getIframeParameters('missing')).toBeNull()
    })

    it('returns null values for missing parameters in a list', () => {
        expect(getIframeParameters(['missing'])).toEqual({missing: null})
    })

    it('does not read malformed referrers', () => {
        Object.defineProperty(globalThis, 'document', {
            configurable: true,
            value: {referrer: 'not-a-url'}
        })

        expect(getIframeParameters('id')).toBeNull()
    })

    it('ignores empty parameter names', () => {
        expect(getIframeParameters('')).toBeNull()
        expect(getIframeParameters(['id', '', '  ', 'test'])).toEqual({
            id: '10',
            test: 'Y'
        })
    })
})
