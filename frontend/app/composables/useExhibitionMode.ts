export function useExhibitionMode(): boolean {
  return useRuntimeConfig().public.siteMode !== 'ordering'
}
