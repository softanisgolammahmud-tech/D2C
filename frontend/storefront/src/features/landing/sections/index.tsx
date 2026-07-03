import { useEffect, useMemo, useState } from 'react'
import type { PageSection, SectionProps } from '@d2c/builder-schema'
import { formatPrice } from '../../../shared/lib/api'
import type { Product } from '../../../shared/types/store'
import { findProductById, useProducts } from '../../catalog/useProducts'
import CodOrderForm from '../../order/CodOrderForm'
import { useCta } from '../CtaContext'

/* ---------- shared helpers ---------- */

function useBoundProduct(binding: { productId: number } | null | undefined): Product | undefined {
  const { data: products } = useProducts()
  return findProductById(products, binding?.productId)
}

function CtaButton({
  text,
  action,
  targetUrl,
  large,
}: {
  text: string
  action: SectionProps<'hero_single_product'>['ctaAction']
  targetUrl?: string
  large?: boolean
}) {
  const { fire } = useCta()
  return (
    <button
      type="button"
      onClick={() => fire(action, targetUrl)}
      className={`rounded-xl font-bold text-white shadow-lg transition hover:opacity-90 ${
        large ? 'px-8 py-4 text-lg' : 'px-6 py-3 text-base'
      }`}
      style={{ backgroundColor: 'var(--color-accent)' }}
    >
      {text}
    </button>
  )
}

function SectionShell({
  children,
  className = '',
}: {
  children: React.ReactNode
  className?: string
}) {
  return <div className={`mx-auto w-full max-w-3xl px-4 ${className}`}>{children}</div>
}

/* ---------- sections ---------- */

export function HeroSingleProduct({ props }: { props: SectionProps<'hero_single_product'> }) {
  const product = useBoundProduct(props.productBinding)
  const image = props.imageUrl || product?.images?.find((i) => i.is_primary)?.url || product?.images?.[0]?.url

  return (
    <section className="py-12 text-center md:py-20" style={{ color: 'var(--color-primary)' }}>
      <SectionShell>
        {props.badgeText ? (
          <span
            className="inline-block rounded-full px-4 py-1.5 text-xs font-bold uppercase tracking-wide text-white"
            style={{ backgroundColor: 'var(--color-accent)' }}
          >
            {props.badgeText}
          </span>
        ) : null}
        <h1 className="mt-4 text-3xl font-extrabold leading-tight md:text-5xl">{props.headline}</h1>
        {props.subheadline ? (
          <p className="mx-auto mt-3 max-w-xl text-base text-slate-600 md:text-lg">
            {props.subheadline}
          </p>
        ) : null}
        {image ? (
          <img
            src={image}
            alt={product?.title ?? props.headline}
            className="mx-auto mt-8 max-h-80 rounded-2xl object-contain shadow-xl"
          />
        ) : null}
        {product ? (
          <p className="mt-6 text-xl font-bold">
            {formatPrice(product.price_minor)}
            {product.compare_at_price_minor ? (
              <span className="ml-2 text-base font-medium text-slate-400 line-through">
                {formatPrice(product.compare_at_price_minor)}
              </span>
            ) : null}
          </p>
        ) : null}
        <div className="mt-6">
          <CtaButton text={props.ctaText} action={props.ctaAction} targetUrl={props.ctaTargetUrl} large />
        </div>
      </SectionShell>
    </section>
  )
}

export function VideoHero({ props }: { props: SectionProps<'video_hero'> }) {
  const isEmbed = props.videoUrl.includes('youtube') || props.videoUrl.includes('youtu.be')

  return (
    <section className="bg-slate-950 py-12 text-center text-white md:py-16">
      <SectionShell>
        <h1 className="text-3xl font-extrabold leading-tight md:text-4xl">{props.headline}</h1>
        {props.subheadline ? (
          <p className="mx-auto mt-3 max-w-xl text-slate-300">{props.subheadline}</p>
        ) : null}
        <div className="mt-8 overflow-hidden rounded-2xl bg-black shadow-2xl">
          {props.videoUrl ? (
            isEmbed ? (
              <iframe
                src={props.videoUrl}
                title={props.headline}
                className="aspect-video w-full"
                allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture"
                allowFullScreen
              />
            ) : (
              <video src={props.videoUrl} controls playsInline className="aspect-video w-full" />
            )
          ) : (
            <div className="flex aspect-video w-full items-center justify-center text-slate-500">
              Video coming soon
            </div>
          )}
        </div>
        <div className="mt-8">
          <CtaButton text={props.ctaText} action={props.ctaAction} large />
        </div>
      </SectionShell>
    </section>
  )
}

export function BenefitsGrid({ props }: { props: SectionProps<'benefits_grid'> }) {
  return (
    <section className="bg-slate-50 py-12 md:py-16">
      <SectionShell>
        {props.title ? (
          <h2 className="text-center text-2xl font-bold md:text-3xl">{props.title}</h2>
        ) : null}
        <div className="mt-8 grid gap-4 sm:grid-cols-2 md:grid-cols-3">
          {props.items.map((item, i) => (
            <div key={i} className="rounded-2xl bg-white p-5 shadow-sm">
              {item.emoji ? <p className="text-3xl">{item.emoji}</p> : null}
              <h3 className="mt-2 font-bold">{item.title}</h3>
              {item.description ? (
                <p className="mt-1 text-sm text-slate-600">{item.description}</p>
              ) : null}
            </div>
          ))}
        </div>
      </SectionShell>
    </section>
  )
}

export function BeforeAfter({ props }: { props: SectionProps<'before_after'> }) {
  return (
    <section className="py-12 md:py-16">
      <SectionShell>
        {props.title ? (
          <h2 className="text-center text-2xl font-bold md:text-3xl">{props.title}</h2>
        ) : null}
        <div className="mt-8 grid grid-cols-2 gap-4">
          {[
            { url: props.beforeImageUrl, label: props.beforeLabel },
            { url: props.afterImageUrl, label: props.afterLabel },
          ].map((side, i) => (
            <figure key={i} className="overflow-hidden rounded-2xl bg-slate-100 shadow">
              {side.url ? (
                <img src={side.url} alt={side.label} className="aspect-square w-full object-cover" />
              ) : (
                <div className="flex aspect-square items-center justify-center text-slate-400">
                  {side.label}
                </div>
              )}
              <figcaption className="py-2 text-center text-sm font-semibold">{side.label}</figcaption>
            </figure>
          ))}
        </div>
      </SectionShell>
    </section>
  )
}

export function TestimonialSlider({ props }: { props: SectionProps<'testimonial_slider'> }) {
  return (
    <section className="py-12 md:py-16">
      <SectionShell>
        {props.title ? (
          <h2 className="text-center text-2xl font-bold md:text-3xl">{props.title}</h2>
        ) : null}
        <div className="mt-8 flex snap-x snap-mandatory gap-4 overflow-x-auto pb-2">
          {props.items.map((item, i) => (
            <blockquote
              key={i}
              className="min-w-[85%] snap-center rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:min-w-[45%]"
            >
              {item.rating ? (
                <p className="text-amber-400">{'★'.repeat(item.rating)}{'☆'.repeat(5 - item.rating)}</p>
              ) : null}
              <p className="mt-2 text-sm text-slate-700">“{item.quote}”</p>
              <footer className="mt-3 text-sm font-semibold">
                {item.name}
                {item.location ? (
                  <span className="ml-1 font-normal text-slate-400">· {item.location}</span>
                ) : null}
              </footer>
            </blockquote>
          ))}
        </div>
      </SectionShell>
    </section>
  )
}

export function PricingOffer({ props }: { props: SectionProps<'pricing_offer'> }) {
  const product = useBoundProduct(props.productBinding)

  return (
    <section className="py-12 md:py-16" style={{ color: 'var(--color-primary)' }}>
      <SectionShell>
        <div className="rounded-3xl border-2 p-8 text-center shadow-xl" style={{ borderColor: 'var(--color-accent)' }}>
          {props.title ? <h2 className="text-2xl font-bold md:text-3xl">{props.title}</h2> : null}
          {product ? (
            <p className="mt-4">
              <span className="text-4xl font-extrabold" style={{ color: 'var(--color-accent)' }}>
                {formatPrice(product.price_minor)}
              </span>
              {props.showCompareAtPrice && product.compare_at_price_minor ? (
                <span className="ml-3 text-xl text-slate-400 line-through">
                  {formatPrice(product.compare_at_price_minor)}
                </span>
              ) : null}
            </p>
          ) : (
            <p className="mt-4 text-sm text-slate-500">Bind a product to show live pricing</p>
          )}
          {props.offerText ? <p className="mt-2 text-sm text-slate-600">{props.offerText}</p> : null}
          <div className="mt-6">
            <CtaButton text={props.ctaText} action={props.ctaAction} />
          </div>
        </div>
      </SectionShell>
    </section>
  )
}

export function CodOrderFormSection({ props }: { props: SectionProps<'cod_order_form'> }) {
  const product = useBoundProduct(props.productBinding)

  return (
    <section className="bg-slate-50 py-12 md:py-16" data-order-form>
      <SectionShell className="max-w-lg">
        <div className="rounded-3xl bg-white p-6 shadow-xl md:p-8">
          {props.title ? <h2 className="text-center text-2xl font-bold">{props.title}</h2> : null}
          {props.subtitle ? (
            <p className="mt-1 text-center text-sm text-slate-500">{props.subtitle}</p>
          ) : null}
          <div className="mt-6">
            {product ? (
              <CodOrderForm
                product={product}
                fields={props.fields}
                buttonText={props.buttonText}
                successMessage={props.successMessage}
                variantMode={props.productBinding?.variantMode ?? 'single'}
                defaultVariantId={props.productBinding?.defaultVariantId ?? undefined}
              />
            ) : (
              <p className="rounded-lg bg-amber-50 p-3 text-center text-sm text-amber-700">
                No product is bound to this order form yet.
              </p>
            )}
          </div>
        </div>
      </SectionShell>
    </section>
  )
}

export function StickyCtaBar({ props }: { props: SectionProps<'sticky_cta_bar'> }) {
  const { fire } = useCta()

  return (
    <div className="fixed inset-x-0 bottom-0 z-50 border-t border-slate-200 bg-white/95 px-4 py-3 shadow-2xl backdrop-blur">
      <div className="mx-auto flex max-w-3xl items-center justify-between gap-3">
        <p className="text-sm font-semibold" style={{ color: 'var(--color-primary)' }}>
          {props.text}
        </p>
        <button
          type="button"
          onClick={() => fire(props.ctaAction)}
          className="shrink-0 rounded-xl px-5 py-2.5 text-sm font-bold text-white"
          style={{ backgroundColor: 'var(--color-accent)' }}
        >
          {props.buttonText}
        </button>
      </div>
    </div>
  )
}

export function WhatsappStrip({ props }: { props: SectionProps<'whatsapp_strip'> }) {
  const href = `https://wa.me/${props.phoneNumber.replace(/\D/g, '')}?text=${encodeURIComponent(props.message)}`

  return (
    <section className="bg-emerald-600 py-8 text-center text-white">
      <SectionShell>
        {props.title ? <h2 className="text-xl font-bold">{props.title}</h2> : null}
        <a
          href={href}
          target="_blank"
          rel="noreferrer"
          className="mt-4 inline-block rounded-xl bg-white px-6 py-3 font-bold text-emerald-700 shadow-lg"
        >
          💬 {props.buttonText}
        </a>
      </SectionShell>
    </section>
  )
}

export function FaqAccordion({ props }: { props: SectionProps<'faq_accordion'> }) {
  return (
    <section className="py-12 md:py-16">
      <SectionShell className="max-w-2xl">
        {props.title ? (
          <h2 className="text-center text-2xl font-bold md:text-3xl">{props.title}</h2>
        ) : null}
        <div className="mt-6 space-y-3">
          {props.items.map((item, i) => (
            <details key={i} className="group rounded-xl border border-slate-200 bg-white p-4">
              <summary className="cursor-pointer list-none font-semibold marker:hidden">
                {item.question}
              </summary>
              <p className="mt-2 text-sm text-slate-600">{item.answer}</p>
            </details>
          ))}
        </div>
      </SectionShell>
    </section>
  )
}

export function GuaranteeBox({ props }: { props: SectionProps<'guarantee_box'> }) {
  return (
    <section className="py-10">
      <SectionShell className="max-w-2xl">
        <div className="flex items-start gap-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-6">
          <p className="text-4xl">🛡️</p>
          <div>
            <h3 className="font-bold text-emerald-900">{props.title}</h3>
            <p className="mt-1 text-sm text-emerald-800">{props.description}</p>
            {props.badgeText ? (
              <span className="mt-2 inline-block rounded-full bg-emerald-600 px-3 py-1 text-xs font-bold text-white">
                {props.badgeText}
              </span>
            ) : null}
          </div>
        </div>
      </SectionShell>
    </section>
  )
}

function useCountdown(endsAt: string) {
  const target = useMemo(() => new Date(endsAt).getTime(), [endsAt])
  const [now, setNow] = useState(() => Date.now())

  useEffect(() => {
    const timer = setInterval(() => setNow(Date.now()), 1000)
    return () => clearInterval(timer)
  }, [])

  const remaining = Math.max(0, target - now)
  return {
    expired: remaining <= 0,
    hours: Math.floor(remaining / 3_600_000),
    minutes: Math.floor((remaining % 3_600_000) / 60_000),
    seconds: Math.floor((remaining % 60_000) / 1000),
  }
}

export function CountdownOffer({ props }: { props: SectionProps<'countdown_offer'> }) {
  const { expired, hours, minutes, seconds } = useCountdown(props.endsAt)

  return (
    <section className="py-8 text-center text-white" style={{ backgroundColor: 'var(--color-accent)' }}>
      <SectionShell>
        {expired ? (
          <p className="font-semibold">{props.expiredText}</p>
        ) : (
          <>
            <h2 className="text-lg font-bold">{props.title}</h2>
            <div className="mt-3 flex justify-center gap-3">
              {[
                { value: hours, label: 'hrs' },
                { value: minutes, label: 'min' },
                { value: seconds, label: 'sec' },
              ].map((unit) => (
                <div key={unit.label} className="min-w-16 rounded-xl bg-black/20 px-3 py-2">
                  <p className="text-2xl font-extrabold tabular-nums">
                    {String(unit.value).padStart(2, '0')}
                  </p>
                  <p className="text-xs uppercase opacity-80">{unit.label}</p>
                </div>
              ))}
            </div>
          </>
        )}
      </SectionShell>
    </section>
  )
}

export function Footer({ props, storeName }: { props: SectionProps<'footer'>; storeName?: string }) {
  return (
    <footer className="border-t border-slate-200 bg-slate-50 py-8 text-center text-sm text-slate-500">
      <SectionShell>
        <p className="font-semibold text-slate-700">{props.shopName || storeName || ''}</p>
        {props.links && props.links.length > 0 ? (
          <nav className="mt-2 flex flex-wrap justify-center gap-4">
            {props.links.map((link, i) => (
              <a key={i} href={link.url} className="hover:text-slate-800 hover:underline">
                {link.label}
              </a>
            ))}
          </nav>
        ) : null}
        {props.note ? <p className="mt-2">{props.note}</p> : null}
      </SectionShell>
    </footer>
  )
}

/* ---------- renderer ---------- */

export function RenderSection({ section, storeName }: { section: PageSection; storeName?: string }) {
  switch (section.type) {
    case 'hero_single_product':
      return <HeroSingleProduct props={section.props} />
    case 'video_hero':
      return <VideoHero props={section.props} />
    case 'benefits_grid':
      return <BenefitsGrid props={section.props} />
    case 'before_after':
      return <BeforeAfter props={section.props} />
    case 'testimonial_slider':
      return <TestimonialSlider props={section.props} />
    case 'pricing_offer':
      return <PricingOffer props={section.props} />
    case 'cod_order_form':
      return <CodOrderFormSection props={section.props} />
    case 'sticky_cta_bar':
      return <StickyCtaBar props={section.props} />
    case 'whatsapp_strip':
      return <WhatsappStrip props={section.props} />
    case 'faq_accordion':
      return <FaqAccordion props={section.props} />
    case 'guarantee_box':
      return <GuaranteeBox props={section.props} />
    case 'countdown_offer':
      return <CountdownOffer props={section.props} />
    case 'footer':
      return <Footer props={section.props} storeName={storeName} />
    default:
      return null
  }
}
