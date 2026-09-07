export type IframeParameterNames = string | readonly string[]
export type IframeParameters = Record<string, string | null>

const readReferrer = (): string => {
    if (typeof document === 'undefined') {
        return ''
    }

    return document.referrer.trim()
}

const readParameters = (referrer: string): URLSearchParams | null => {
    if (referrer === '') {
        return null
    }

    try {
        return new URL(referrer).searchParams
    } catch {
        return null
    }
}

export const getIframeParameters = (
    parameterNames: IframeParameterNames
): string | IframeParameters | null => {
    const searchParams = readParameters(readReferrer())

    if (typeof parameterNames === 'string') {
        if (parameterNames.trim() === '') {
            return null
        }

        return searchParams?.get(parameterNames) ?? null
    }

    const parameters: IframeParameters = {}
    for (const parameterName of parameterNames) {
        if (parameterName.trim() === '') {
            continue
        }

        parameters[parameterName] = searchParams?.get(parameterName) ?? null
    }

    return parameters
}
