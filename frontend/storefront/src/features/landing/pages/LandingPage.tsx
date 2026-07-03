import { useEffect, useMemo } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import type { CtaAction } from '@d2c/builder-schema'
import { api, type ApiResponse } from '../../../shared/lib/api'
import type { StorePageData } from '../../../shared/types/store'
import { findProductById, useProducts } from '../../catalog/useProducts'
import { useStore } from '../../store/StoreContext'
import { CtaContext, scrollToOrderForm, type CtaContextValue } from '../CtaContext'
import { RenderSection } from '../sections'

export default function LandingPage() {
  const { slug } = useParams<{ slug: string }>()
  const navigate = useNavigate()
  const { store } = useStore()
  const { data: products } = useProducts()

  const { data, isLoading, isError } = useQuery({
    queryKey: ['store-page', slug],
    enabled: Boolean(slug),
    queryFn: async () => {
      const { data: res } = await api.get<ApiResponse<StorePageData>>(`/store/pages/${slug}`)
      return res.data
    },
  })

  const schema = data?.schema

  useEffect(() => {
    if (schema?.seo.title) document.title = schema.seo.title
  }, [schema?.seo.title])

  const cta: CtaContextValue = useMemo(
    () => ({
      fire: (action: CtaAction, targetUrl?: string) => {
        switch (action) {
          case 'open_order_form':
          case 'scroll_to_section':
            scrollToOrderForm()
            break
          case 'add_to_cart': {
            const boundId = schema?.sections
              .map((s) => ('productBinding' in s.props ? s.props.productBinding?.productId : undefined))
              .find((id): id is number => typeof id === 'number')
            const product = findProductById(products, boundId)
            navigate(product ? `/products/${product.slug}` : '/')
            break
          }
          case 'whatsapp': {
            const strip = schema?.sections.find((s) => s.type === 'whatsapp_strip')
            if (strip && strip.type === 'whatsapp_strip') {
              const phone = strip.props.phoneNumber.replace(/\D/g, '')
              window.open(
                `https://wa.me/${phone}?text=${encodeURIComponent(strip.props.message)}`,
                '_blank',
              )
            }
            break
          }
          case 'external_url':
            if (targetUrl) window.open(targetUrl, '_blank')
            break
        }
      },
    }),
    [schema, products, navigate],
  )

  if (isLoading) {
    return (
      <div className="flex min-h-screen items-center justify-center text-slate-400">
        Loading page…
      </div>
    )
  }

  if (isError || !schema) {
    return (
      <div className="flex min-h-screen flex-col items-center justify-center gap-3 text-center">
        <p className="text-5xl">🔍</p>
        <h1 className="text-xl font-bold">Page not found</h1>
        <p className="text-sm text-slate-500">This page is not published or does not exist.</p>
        <Link to="/" className="text-sm font-semibold text-red-600 hover:underline">
          Go to store home
        </Link>
      </div>
    )
  }

  const hasStickyBar = schema.sections.some((s) => s.type === 'sticky_cta_bar')

  return (
    <CtaContext.Provider value={cta}>
      <div
        className={hasStickyBar ? 'pb-20' : ''}
        style={
          {
            '--color-primary': schema.theme.primaryColor,
            '--color-accent': schema.theme.accentColor,
            fontFamily: `${schema.theme.fontBody}, ui-sans-serif, system-ui, sans-serif`,
          } as React.CSSProperties
        }
      >
        {schema.sections.map((section) => (
          <section key={section.id} id={`section-${section.id}`}>
            <RenderSection section={section} storeName={store?.name} />
          </section>
        ))}
      </div>
    </CtaContext.Provider>
  )
}
