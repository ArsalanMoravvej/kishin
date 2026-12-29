export function usePhoneAuthEnabled(): boolean {
  if (!useExhibitionMode()) return true

  const https = import.meta.server
    ? useRequestHeaders(['x-forwarded-proto'])['x-forwarded-proto'] === 'https'
    : window.location.protocol === 'https:'

  return https && String(useRuntimeConfig().public.phoneAuthEnabled) === 'true'
}
