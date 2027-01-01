export const useAccommodationGroupLabels = () => {
  const { t } = useI18n()

  const countLabel = (count: number) =>
    `· ${t('property.accommodations.group.count', { count }, count)}`

  return { countLabel }
}
