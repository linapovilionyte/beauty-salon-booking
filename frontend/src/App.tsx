import { useEffect, useState } from 'react'
import {
  getSalons,
  createSalon,
  updateSalon,
  deleteSalon,
} from './services/salonService'

import type { SalonData } from './services/salonService'
import {
  getServices,
  createService,
  updateService,
  deleteService,
} from './services/serviceService'

import type { ServiceData } from './services/serviceService'
import {
  createReservation,
  getReservations,
  updateReservation,
  deleteReservation,
} from './services/reservationService'

import type { UpdateReservationData } from './services/reservationService'
import { getStoredUser, logout } from './services/authService'
import AuthForm from './components/AuthForm'
import type { AuthUser, Reservation, Salon, Service } from './types'
import './App.css'

function App() {
  const [user, setUser] = useState<AuthUser | null>(getStoredUser)
  const [salons, setSalons] = useState<Salon[]>([])
  const [loadingSalons, setLoadingSalons] = useState(true)
  const [salonError, setSalonError] = useState('')
  const [editingSalon, setEditingSalon] = useState<Salon | null>(null)
  const [isSalonModalOpen, setIsSalonModalOpen] = useState(false)
  const [deletingSalonId, setDeletingSalonId] = useState<number | null>(null)

  const [salonActionLoading, setSalonActionLoading] = useState(false)
  const [salonActionMessage, setSalonActionMessage] = useState('')
  const [salonName, setSalonName] = useState('')
  const [salonAddress, setSalonAddress] = useState('')
  const [salonPhone, setSalonPhone] = useState('')
  const [salonEmail, setSalonEmail] = useState('')
  const [salonDescription, setSalonDescription] = useState('')

  const [editingService, setEditingService] = useState<Service | null>(null)
  const [deletingServiceId, setDeletingServiceId] = useState<number | null>(null)

  const [serviceActionLoading, setServiceActionLoading] = useState(false)
  const [serviceActionMessage, setServiceActionMessage] = useState('')
  const [serviceActionError, setServiceActionError] = useState('')

  const [isServiceModalOpen, setIsServiceModalOpen] = useState(false)

  const [serviceSalonId, setServiceSalonId] = useState('')
  const [serviceName, setServiceName] = useState('')
  const [serviceDescription, setServiceDescription] = useState('')
  const [serviceDuration, setServiceDuration] = useState('60')
  const [servicePrice, setServicePrice] = useState('')

  const [services, setServices] = useState<Service[]>([])
  const [loadingServices, setLoadingServices] = useState(true)
  const [serviceError, setServiceError] = useState('')
  const [reservations, setReservations] = useState<Reservation[]>([])
  const [loadingReservations, setLoadingReservations] = useState(false)
  const [reservationError, setReservationError] = useState('')
  const [editingReservation, setEditingReservation] =
    useState<Reservation | null>(null)
  const [deletingReservationId, setDeletingReservationId] =
    useState<number | null>(null)

  const [editDateTime, setEditDateTime] = useState('')
  const [editPhone, setEditPhone] = useState('')
  const [editNotes, setEditNotes] =useState('')

  const [reservationActionLoading, setReservationActionLoading] =
    useState(false)

  const [reservationActionMessage, setReservationActionMessage] =
    useState('')

  const [selectedSalonId, setSelectedSalonId] = useState('')
  const [selectedServiceId, setSelectedServiceId] = useState('')
  const [clientName, setClientName] = useState('')
  const [clientEmail, setClientEmail] = useState('')
  const [clientPhone, setClientPhone] = useState('')
  const [reservationDateTime, setReservationDateTime] = useState('')
  const [notes, setNotes] = useState('')

  const [bookingLoading, setBookingLoading] = useState(false)
  const [bookingMessage, setBookingMessage] = useState('')
  const [bookingError, setBookingError] = useState('')

  const [isMenuOpen, setIsMenuOpen] = useState(false)

  const handleAuthenticated = (authenticatedUser: AuthUser) => {
    setUser(authenticatedUser)
    setBookingMessage('')
    setBookingError('')
  }

  const handleLogout = async () => {
    try {
      await logout()
    } catch {
      // Net jei serveris nepasiekiamas, vietinę sesiją vis tiek užbaigiame.
    } finally {
      setUser(null)
      setSalons([])
      setServices([])
      setSelectedSalonId('')
      setSelectedServiceId('')
      setBookingMessage('')
      setBookingError('')
    }
  }

  const minDateTime = new Date(
    Date.now() - new Date().getTimezoneOffset() * 60000,
  )
    .toISOString()
    .slice(0, 16)

  const availableServices = services.filter(
    (service) => service.salon_id === Number(selectedSalonId),
  )

  useEffect(() => {
    if (!user) {
      setSalons([])
      setServices([])
      setLoadingSalons(false)
      setLoadingServices(false)
      return
    }

    const fetchData = async () => {
      setLoadingSalons(true)
      setLoadingServices(true)
      setSalonError('')
      setServiceError('')

      try {
        const data = await getSalons()
        setSalons(data)
      } catch {
        setSalonError('Nepavyko įkelti salonų. Bandykite dar kartą.')
      } finally {
        setLoadingSalons(false)
      }

      try {
        const data = await getServices()
        setServices(data)
      } catch {
        setServiceError('Nepavyko įkelti paslaugų. Bandykite dar kartą.')
      } finally {
        setLoadingServices(false)
      }

      try {
        setLoadingReservations(true)
        setReservationError('')

        const data = await getReservations()
        setReservations(data)
      } catch {
        setReservationError(
          'Nepavyko įkelti rezervacijų. Bandykite dar kartą',
        )
      } finally {
        setLoadingReservations(false)
      }
    }

    fetchData()
  }, [user])

  const handleServiceSubmit = async (
    event: React.FormEvent<HTMLFormElement>,
  ) => {
    event.preventDefault()

    setServiceActionLoading(true)
    setServiceActionMessage('')
    setServiceActionError('')

    const data: ServiceData = {
      salon_id: Number(serviceSalonId),
      name: serviceName,
      description: serviceDescription || null,
      duration_minutes: Number(serviceDuration),
      price: Number(servicePrice),
    }

    try {
      if (editingService) {
        const updatedService = await updateService(editingService.id, data)

        setServices((current) =>
          current.map((service) =>
            service.id === updatedService.id ? updatedService : service,
          ),
        )

        setServiceActionMessage('Paslauga sėkmingai sukurta!')
      } else {
        const newService = await createService(data)

        setServices((current) => [...current, newService])

        setServiceActionMessage('Paslauga sėkmingai sukurta!')
      }

      setIsServiceModalOpen(false)
      setEditingService(null)
      setServiceSalonId('')
      setServiceName('')
      setServiceDescription('')
      setServiceDuration('60')
      setServicePrice('')
    } catch {
      setServiceActionError(
        'Nepavyko išsaugoti paslaugos. Patikrinkite duomenis ir bandykite dar kartą.',
      )
    } finally {
      setServiceActionLoading(false)
    }
  }

  const handleDeleteService = async (id: number) => {
    setServiceActionLoading(true)
    setServiceActionMessage('')
    setServiceActionError('')

    try {
      await deleteService(id)

      setServices((current) =>
        current.filter((service) => service.id !== id),
      )

      setDeletingServiceId(null)
      setServiceActionMessage('Paslauga sėkmingai ištrinta!')
    } catch {
      setServiceActionError(
        'Nepavyko ištrinti paslaugos. Bandykite dar kartą.',
      )
    } finally {
      setServiceActionLoading(false)
    }
  }

  const handleSalonSubmit = async (
    event: React.FormEvent<HTMLFormElement>,
  ) => {
    event.preventDefault()

    setSalonActionLoading(true)
    setSalonActionMessage('')
    setSalonError('')

    const data: SalonData = {
      name: salonName,
      address: salonAddress,
      phone: salonPhone || null,
      email: salonEmail || null,
      description: salonDescription || null,
    }

    try {
      if (editingSalon) {
        const updatedSalon = await updateSalon(editingSalon.id, data)

        setSalons((current) =>
          current.map((salon) =>
            salon.id === updatedSalon.id ? updatedSalon : salon,
          ),
        )

        setSalonActionMessage('Salonas sėkmingai atnaujintas!')
      } else {
        const newSalon = await createSalon(data)

        setSalons((current) => [...current, newSalon])

        setSalonActionMessage('Salonas sėkmingai sukurtas')
      }

      setIsSalonModalOpen(false)
      setEditingSalon(null)
      setSalonName('')
      setSalonAddress('')
      setSalonPhone('')
      setSalonEmail('')
      setSalonDescription('')
    } catch {
      setSalonError('Nepavyko išsaugoti salono. Patikrinkite duomenis ir bandykite dar kartą.')
    } finally {
      setSalonActionLoading(false)
    }
  }

  const handleDeleteSalon = async (id: number) => {
    setSalonActionLoading(true)
    setSalonActionMessage('')
    setSalonError('')

    try {
      await deleteSalon(id)

      setSalons((current) =>
        current.filter((salon) => salon.id !== id),
      )

      setSalonActionMessage('Salonas sėkmingai ištrintas!')
      setDeletingSalonId(null)
    } catch {
      setSalonError(
        'Nepavyko ištrinti salono. Patikrinkite, ar jis neturi susijusių paslaugų.',
      )
    } finally {
      setSalonActionLoading(false)
    }
  }

  const handleEditReservation = async (
    event: React.FormEvent<HTMLFormElement>,
  ) => {
    event.preventDefault()

    if (!editingReservation) return

    setReservationActionLoading(true)
    setReservationActionMessage('')
    setReservationError('')

    const updatedData: UpdateReservationData = {
      reservation_datetime: editDateTime,
      client_phone: editPhone || null,
      notes: editNotes || null,
    }

    try {
      const updatedReservation = await updateReservation(
        editingReservation.id,
        updatedData,
      )

      setReservations((current) =>
        current.map((reservation) =>
          reservation.id === updatedReservation.id
            ? updatedReservation
            : reservation,
        ),
      )

      setEditingReservation(null)
      setReservationActionMessage('Rezervacija sėkmingai atnaujinta!')
    } catch {
      setReservationError('Nepavyko atnaujinti rezervacijos. Bandykite dar kartą.')
    } finally {
      setReservationActionLoading(false)
    }
  }

  const handleDeleteReservation = async (id: number) => {
    setReservationActionLoading(true)
    setReservationActionMessage('')
    setReservationError('')

    try {
      await deleteReservation(id)

      setReservations((current) =>
        current.filter((reservation) => reservation.id !== id),
      )

      setReservationActionMessage('Rezervacija sėkmingai ištrinta!')
      setDeletingReservationId(null)
    } catch {
      setReservationError('Nepavyko ištrinti rezervacijos. Bandykite dar kartą.')
    } finally {
      setReservationActionLoading(false)
    }
  }

  const handleBookingSubmit = async (
    event: React.FormEvent<HTMLFormElement>,
  ) => {
    event.preventDefault()

    setBookingLoading(true)
    setBookingMessage('')
    setBookingError('')

    try {
      await createReservation({
        service_id: Number(selectedServiceId),
        client_name: clientName,
        client_email: clientEmail,
        client_phone: clientPhone || undefined,
        reservation_datetime: reservationDateTime,
        notes: notes || undefined,
      })

      setBookingMessage('Jūsų rezervacija sėkmingai pateikta!')

      setSelectedSalonId('')
      setSelectedServiceId('')
      setClientName('')
      setClientEmail('')
      setClientPhone('')
      setReservationDateTime('')
      setNotes('')
    } catch {
      setBookingError(
        'Nepavyko pateikti rezervacijos. Patikrinkite duomenis ir bandykite dar kartą.',
      )
    } finally {
      setBookingLoading(false)
    }
  }

  return (
    <main>
      <header className="navbar">
        <a
          href="#home"
          className="logo"
          onClick={() => setIsMenuOpen(false)}
        >
          ÉLÉA<span>.</span>
        </a>

        <button
          type="button"
          className="menu-toggle"
          aria-label={isMenuOpen ? 'Uždaryti meniu' : 'Atidaryti meniu'}
          aria-expanded={isMenuOpen}
          aria-controls="main-navigation"
          onClick={() => setIsMenuOpen(!isMenuOpen)}
        >
          <svg
            viewBox="0 0 24 24"
            width="25"
            height="25"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.7"
            strokeLinecap="round"
            aria-hidden="true"
          >
            {isMenuOpen ? (
              <path d="M6 6L18 18M18 6L6 18" />
            ) : (
              <path d="M3 7H21M3 12H21M3 17H21" />
            )}
          </svg>
        </button>

        <nav
        id="main-navigation"
        className={`nav-links ${isMenuOpen ? 'is-open' : ''}`}
        >
          <a href="#home" onClick={() => setIsMenuOpen(false)}>
            <svg viewBox="0 0 24 24" width="18" height="18"
              fill="none" stroke="currentColor" strokeWidth="1.5"
              strokeLinecap="round" strokeLinejoin="round"
              aria-hidden="true"
            >
              <path d="m3 10 9-7 9 7" />
              <path d="M5 9v12h14V9M9 21v-7h6v7" />
            </svg>
            Pradžia
          </a>
          <a href="#about" onClick={() => setIsMenuOpen(false)}>
            <svg viewBox="0 0 24 24" width="18" height="18"
              fill="none" stroke="currentColor" strokeWidth="1.5"
              strokeLinecap="round" strokeLinejoin="round"
              aria-hidden="true"
            >
              <circle cx="12" cy="8" r="4" />
              <path d="M5 21v-2a7 7 0 0 1 14 0v2" />
            </svg>
            Apie mus
          </a>
          <a href="#services" onClick={() => setIsMenuOpen(false)}>
            <svg viewBox="0 0 24 24" width="18" height="18"
              fill="none" stroke="currentColor" strokeWidth="1.5"
              strokeLinecap="round" strokeLinejoin="round"
              aria-hidden="true"
            >
              <path d="M4 7h16M4 12h16M4 17h16" />
              <circle cx="7" cy="7" r="1.5" />
              <circle cx="17" cy="12" r="1.5" />
              <circle cx="9" cy="17" r="1.5" />
            </svg>
            Paslaugos
          </a>
          <a href="#contact" onClick={() => setIsMenuOpen(false)}>
            <svg viewBox="0 0 24 24" width="18" height="18"
              fill="none" stroke="currentColor" strokeWidth="1.5"
              strokeLinecap="round" strokeLinejoin="round"
              aria-hidden="true"
            >
              <rect x="3" y="5" width="18" height="14" rx="2" />
              <path d="m3 7 9 6 9-6" />
            </svg>
            Kontaktai
          </a>
        </nav>

        {user ? (
          <div className="nav-auth">
            <span className="nav-user">Sveiki, {user.name}!</span>
            <button
              type="button"
              className="nav-button logout-button"
              onClick={() => {
                setIsMenuOpen(false)
                void handleLogout()
              }}
            >
              Atsijungti
            </button>
          </div>
        ) : (
          <a
            href="#auth"
            className="nav-button"
            onClick={() => setIsMenuOpen(false)}
          >
            Prisijungti <span>↗</span>
          </a>
        )}
      </header>

      <section className="hero" id="home">
        <div className="hero-content">
          <p className="eyebrow">JŪSŲ GROŽIO AKIMIRKA</p>

          <h1>
            Grožis prasideda
            <br />
            nuo <em>rūpesčio savimi.</em>
          </h1>

          <p className="hero-description">
            Atraskite savo mėgstamiausias grožio procedūras
            ir skirkite laiko sau. Jūs to verta.
          </p>

          <div className="hero-actions">
            <a href="#services" className="primary-button">
              Atrasti paslaugas <span>→</span>
            </a>
            <a href="#about" className="text-button">
              Sužinoti daugiau
            </a>
          </div>

          <div className="hero-note">
            <span>✳</span>
            Mažos akimirkos. Didelis dėmesys sau.
          </div>
        </div>

        <div className="hero-visual">
          <div className="visual-decoration">É</div>
          <div className="visual-caption">
            <span>YOUR TIME TO SHINE</span>
            <span>01 / 03</span>
          </div>
        </div>
      </section>

      <section className="intro-section" id="about">
        <p className="eyebrow">SVEIKI ATVYKĘ Į ÉLÉA</p>
        <h2>
          Vieta, kurioje
          <br />
          <em>grožis susitinka su ramybe.</em>
        </h2>
        <p>
          Tikime, kad rūpinimasis savimi nėra prabanga.
          Tai laikas, kurį skiriate sau, savo savijautai
          ir pasitikėjimui savimi.
        </p>
      </section>

      {user ? (
        <>
          <section className="salons-section" id="salons">
            <div className="section-heading">
              <div>
                <p className="eyebrow">MŪSŲ VIETOS</p>
                <h2>Raskite savo saloną</h2>
              </div>

              {user.role === 'admin' && (
                <button
                  type="button"
                  className="primary-button"
                  onClick={() => {
                    setEditingSalon(null)
                    setSalonName('')
                    setSalonAddress('')
                    setSalonPhone('')
                    setSalonEmail('')
                    setSalonDescription('')
                    setSalonActionMessage('')
                    setSalonError('')
                    setIsSalonModalOpen(true)
                  }}
                >
                  + Pridėti saloną
                </button>
              )}
            </div>

            {loadingSalons && <p>Įkeliami salonai...</p>}
            {salonError && <p>{salonError}</p>}
            {salonActionMessage && (
              <p className="booking-feedback success">{salonActionMessage}</p>
            )}

            <div className="salon-grid">
              {salons.map((salon, index) => (
                <article className="salon-card" key={salon.id}>
                  <img
                    className="salon-image"
                    src={`/images/salon-interior-${index + 1}.png`}
                    alt={`${salon.name} interjeras`}
                  />
                  <h3>{salon.name}</h3>
                  <p>{salon.address}</p>
                  {salon.phone && <p>{salon.phone}</p>}
                  {salon.description && <p>{salon.description}</p>}
                  {user.role === 'admin' && (
                    <div className="reservation-actions">
                      <button
                        type="button"
                        className="text-button"
                        onClick={() => {
                          setEditingSalon(salon)
                          setSalonName(salon.name)
                          setSalonAddress(salon.address)
                          setSalonPhone(salon.phone ?? '')
                          setSalonEmail(salon.email ?? '')
                          setSalonDescription(salon.description ?? '')
                          setSalonActionMessage('')
                          setSalonError('')
                          setIsSalonModalOpen(true)
                        }}
                      >
                        Redaguoti
                      </button>

                      <button
                        type="button"
                        className="text-button"
                        onClick={() => setDeletingSalonId(salon.id)}
                      >
                        Ištrinti
                      </button>
                    </div>
                  )}
                </article>
              ))}
            </div>
            {isSalonModalOpen && (
              <div className="modal-overlay">
                <div
                  className="reservation-modal"
                  role="dialog"
                  aria-modal="true"
                  aria-labelledby="salon-modal-title"
                >
                  <button
                    type="button"
                    className="modal-close"
                    onClick={() => setIsSalonModalOpen(false)}
                    aria-label="Uždaryti"
                    disabled={salonActionLoading}
                  >
                    ×
                  </button>

                  <p className="eyebrow">ÉLÉA ADMINISTRAVIMAS</p>
                  <h2 id="salon-modal-title">
                    {editingSalon ? 'Redaguoti saloną' : 'Pridėti saloną'}
                  </h2>

                  <form onSubmit={handleSalonSubmit}>
                    <div className="form-group">
                      <label htmlFor="salonName">Salono pavadinimas *</label>
                      <input
                        id="salonName"
                        type="text"
                        value={salonName}
                        onChange={(event) => setSalonName(event.target.value)}
                        required
                      />
                    </div>

                    <div className="form-group">
                      <label htmlFor="salonAddress">Adresas *</label>
                      <input
                        id="salonAddress"
                        type="text"
                        value={salonAddress}
                        onChange={(event) => setSalonAddress(event.target.value)}
                        required
                      />
                    </div>

                    <div className="form-group">
                      <label htmlFor="salonPhone">Telefono numeris</label>
                      <input
                        id="salonPhone"
                        type="tel"
                        value={salonPhone}
                        onChange={(event) => setSalonPhone(event.target.value)}
                      />
                    </div>

                    <div className="form-group">
                      <label htmlFor="salonEmail">El. paštas</label>
                      <input
                        id="salonEmail"
                        type="email"
                        value={salonEmail}
                        onChange={(event) => setSalonEmail(event.target.value)}
                      />
                    </div>

                    <div className="form-group">
                      <label htmlFor="salonDescription">Aprašymas</label>
                      <textarea
                        id="salonDescription"
                        value={salonDescription}
                        onChange={(event) => setSalonDescription(event.target.value)}
                        rows={4}
                      />
                    </div>

                    <button
                      type="submit"
                      className="primary-button"
                      disabled={salonActionLoading}
                    >
                      {salonActionLoading
                        ? 'Išsaugoma...'
                        : editingSalon
                          ? 'Išsaugoti pakeitimus'
                          : 'Sukurti saloną'}
                    </button>

                    <button
                      type="button"
                      className="text-button"
                      onClick={() => setIsSalonModalOpen(false)}
                      disabled={salonActionLoading}
                    >
                      Atšaukti
                    </button>
                  </form>
                </div>
              </div>
            )}
            {deletingSalonId !== null && (
              <div className="modal-overlay">
                <div
                  className="reservation-modal"
                  role="dialog"
                  aria-modal="true"
                  aria-labelledby="delete-salon-title"
                >
                  <button
                    type="button"
                    className="modal-close"
                    onClick={() => setDeletingSalonId(null)}
                    aria-label="Uždaryti"
                    disabled={salonActionLoading}
                  >
                    ×
                  </button>

                  <p className="eyebrow">PATVIRTINIMAS</p>
                  <h2 id="delete-salon-title">Ištrinti saloną?</h2>

                  <p>
                    Ar tikrai norite ištrinti šį saloną?
                    Šio veiksmo atšaukti nepavyks.
                  </p>

                  <div className="reservation-actions">
                    <button
                      type="button"
                      className="primary-button"
                      onClick={() => handleDeleteSalon(deletingSalonId)}
                      disabled={salonActionLoading}
                    >
                      {salonActionLoading ? 'Trinama...' : 'Taip, ištrinti'}
                    </button>

                    <button
                      type="button"
                      className="text-button"
                      onClick={() => setDeletingSalonId(null)}
                      disabled={salonActionLoading}
                    >
                      Atšaukti
                    </button>
                  </div>
                </div>
              </div>
            )}
          </section>

          <section className="services-section" id="services">
            <div className="section-heading">
              <div>
                <p className="eyebrow">KĄ SIŪLOME</p>
                <h2>Mūsų paslaugos</h2>
              </div>

              <div className="reservation-actions">
                {user?.role === 'admin' && (
                  <button
                    className="primary-button"
                    onClick={() => {
                      setEditingService(null)
                      setServiceSalonId('')
                      setServiceName('')
                      setServiceDescription('')
                      setServiceDuration('60')
                      setServicePrice('')
                      setIsServiceModalOpen(true)
                    }}
                  >
                    + Pridėti paslaugą
                  </button>
                )}

                <a href="#services" className="text-button">
                  Visos paslaugos →
                </a>
              </div>
            </div>

            {loadingServices && <p>Įkeliamos paslaugos...</p>}
            {serviceError && <p>{serviceError}</p>}
            {serviceActionMessage && (
              <p className="booking-feedback success">
                {serviceActionMessage}
              </p>
            )}

            {serviceActionError && (
              <p className="booking-feedback error">
                {serviceActionError}
              </p>
            )}

            <div className="service-grid">
              {services.map((service, index) => (
                <article className="service-card" key={service.id}>
                  <img
                    className="service-image"
                    src={
                      service.name === 'Moteriškas kirpimas'
                        ? '/images/service-haircut.png'
                        : service.name === 'Plaukų dažymas'
                          ? '/images/service-coloring.png'
                          : service.name === 'Vakarinis makiažas'
                            ? '/images/service-makeup.png'
                            : service.name === 'Manikiūras'
                              ? '/images/service-manicure.png'
                              : service.name === 'Gelinis lakavimas'
                                ? '/images/service-gel-polish.png'
                                : service.name === 'Pedikiūras'
                                  ? '/images/service-pedicure.png'
                                  : service.name === 'Antakių korekcija'
                                    ? '/images/service-brows.png'
                                    : service.name === 'Blakstienų laminavimas'
                                      ? '/images/service-lashes.png'
                                      : service.name === 'Veido valymas'
                                        ? '/images/service-facial.png'
                                        : '/images/hero-spa.png'
                    }
                    alt={service.name}
                  />
                  <div className="service-card-top">
                    <span>{String(index + 1).padStart(2, '0')}</span>
                    <span className="service-icon">✧</span>
                  </div>

                  {(user?.role === 'admin' || user?.role === 'employee') && (
                    <div className="reservation-actions">
                      <button
                        className="text-button"
                        onClick={() => {
                          setEditingService(service)
                          setServiceSalonId(String(service.salon_id))
                          setServiceName(service.name)
                          setServiceDescription(service.description || '')
                          setServiceDuration(String(service.duration_minutes))
                          setServicePrice(String(service.price))
                          setIsServiceModalOpen(true)
                        }}
                      >
                        Redaguoti
                      </button>

                      <button
                        className="text-button"
                        onClick={() => setDeletingServiceId(service.id)}
                      >
                        Ištrinti
                      </button>
                    </div>
                  )}

                  <div>
                    <h3>{service.name}</h3>
                    <p>{service.description}</p>
                    <p>
                      {service.duration_minutes} min. ·{' '}
                      {Number(service.price).toFixed(2)} €
                    </p>
                    <a href="#contact">Rezervuoti ↗</a>
                  </div>
                </article>
              ))}
            </div>
            {isServiceModalOpen && (
              <div className="modal-overlay">
                <div className="reservation-modal">
                  <h2>{editingService ? 'Redaguoti paslaugą' : 'Pridėti paslaugą'}</h2>

                  <form onSubmit={handleServiceSubmit}>
                    <label>Salonas</label>
                    <select
                      value={serviceSalonId}
                      onChange={(event) => setServiceSalonId(event.target.value)}
                      required
                    >
                      <option value="">Pasirinkite saloną</option>
                      {salons.map((salon) => (
                        <option key={salon.id} value={salon.id}>
                          {salon.name}
                        </option>
                      ))}
                    </select>

                    <label>Paslaugos pavadinimas</label>
                    <input
                      type="text"
                      value={serviceName}
                      onChange={(event) => setServiceName(event.target.value)}
                      required
                    />

                    <label>Aprašymas</label>
                    <textarea
                      value={serviceDescription}
                      onChange={(event) => setServiceDescription(event.target.value)}
                    />

                    <label>Trukmė (minutėmis)</label>
                    <input
                      type="number"
                      min="1"
                      value={serviceDuration}
                      onChange={(event) => setServiceDuration(event.target.value)}
                      required
                    />

                    <label>Kaina (€)</label>
                    <input
                      type="number"
                      min="0"
                      step="0.01"
                      value={servicePrice}
                      onChange={(event) => setServicePrice(event.target.value)}
                      required
                    />

                    <div className="reservation-actions">
                      <button
                        type="button"
                        className="text-button"
                        onClick={() => {
                          setIsServiceModalOpen(false)
                          setEditingService(null)
                        }}
                      >
                        Atšaukti
                      </button>

                      <button
                        type="submit"
                        className="primary-button"
                        disabled={serviceActionLoading}
                      >
                        {serviceActionLoading ? 'Saugoma...' : 'Išsaugoti'}
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            )}
            {deletingServiceId !== null && (
              <div className="modal-overlay">
                <div className="reservation-modal">
                  <h2>Ištrinti paslaugą?</h2>
                  <p>Ar tikrai norite ištrinti šią paslaugą? Šio veiksmo atšaukti negalėsite.</p>

                  <div className="reservation-actions">
                    <button
                      className="text-button"
                      onClick={() => setDeletingServiceId(null)}
                    >
                      Atšaukti
                    </button>

                    <button
                      className="primary-button"
                      onClick={() => handleDeleteService(deletingServiceId)}
                      disabled={serviceActionLoading}
                    >
                      {serviceActionLoading ? 'Trinama...' : 'Ištrinti'}
                    </button>
                  </div>
                </div>
              </div>
            )}
          </section>

          <section className="reservations-section" id="reservations">
            <div className="section-heading">
              <div>
                <p className="eyebrow">JŪSŲ VIZITAI</p>
                <h2>Mano rezervacijos</h2>
              </div>
            </div>

            {loadingReservations && <p>Įkeliamos rezervacijos...</p>}

            {reservationError && (
              <p className="booking-feedback error">{reservationError}</p>
            )}
            {reservationActionMessage && (
              <p className="booking-feedback success">
                {reservationActionMessage}
              </p>
            )}

            {!loadingReservations &&
              !reservationError &&
              reservations.length === 0 && (
                <p>Kol kas neturite rezervacijų.</p>
              )}

            <div className="reservation-grid">
              {reservations.map((reservation) => {
                const service = services.find(
                  (item) => item.id === reservation.service_id,
                )

                return (
                  <article className="reservation-card" key={reservation.id}>
                    <h3>{service?.name ?? 'Paslauga'}</h3>

                    <p>
                      {new Date(reservation.reservation_datetime).toLocaleString(
                        'lt-LT',
                      )}
                    </p>

                    <p>
                      Būsena: {reservation.status}
                    </p>

                    {reservation.client_phone && (
                      <p>Telefonas: {reservation.client_phone}</p>
                    )}

                    {reservation.notes && <p>{reservation.notes}</p>}

                    <div className="reservation-actions">
                      <button
                        type="button"
                        className="text-button"
                        onClick={() => {
                          setEditingReservation(reservation)
                          setEditDateTime(
                            new Date(reservation.reservation_datetime)
                              .toISOString()
                              .slice(0, 16),
                          )
                          setEditPhone(reservation.client_phone ?? '')
                          setEditNotes(reservation.notes ?? '')
                          setReservationActionMessage('')
                          setReservationError('')
                        }}
                        disabled={reservationActionLoading}
                      >
                        Redaguoti
                      </button>

                      <button
                        type="button"
                        className="text-button"
                        onClick={() => setDeletingReservationId(reservation.id)}
                        disabled={reservationActionLoading}
                      >
                        Ištrinti
                      </button>
                    </div>
                  </article>
                )
              })}
            </div>
            {editingReservation && (
              <div className="modal-overlay">
                <div
                  className="reservation-modal"
                  role="dialog"
                  aria-modal="true"
                  aria-labelledby="edit-reservation-title"
                >
                  <button
                    type="button"
                    className="modal-close"
                    onClick={() => setEditingReservation(null)}
                    aria-label="Uždaryti"
                  >
                    ×
                  </button>

                  <p className="eyebrow">JŪSŲ VIZITAS</p>
                  <h2 id="edit-reservation-title">Redaguoti rezervaciją</h2>

                  <form onSubmit={handleEditReservation}>
                    <div className="form-group">
                      <label htmlFor="editDateTime">Vizito data ir laikas *</label>
                      <input
                        id="editDateTime"
                        type="datetime-local"
                        value={editDateTime}
                        onChange={(event) => setEditDateTime(event.target.value)}
                        min={minDateTime}
                        required
                      />
                    </div>

                    <div className="form-group">
                      <label htmlFor="editPhone">Telefono numeris</label>
                      <input
                        id="editPhone"
                        type="tel"
                        value={editPhone}
                        onChange={(event) => setEditPhone(event.target.value)}
                        placeholder="+370..."
                      />
                    </div>

                    <div className="form-group">
                      <label htmlFor="editNotes">Papildoma informacija</label>
                      <textarea
                        id="editNotes"
                        value={editNotes}
                        onChange={(event) => setEditNotes(event.target.value)}
                        rows={4}
                        placeholder="Jūsų pageidavimai..."
                      />
                    </div>

                    <button
                      type="submit"
                      className="primary-button"
                      disabled={reservationActionLoading}
                    >
                      {reservationActionLoading ? 'Išsaugoma...' : 'Išsaugoti pakeitimus'}
                    </button>

                    <button
                      type="button"
                      className="test-button"
                      onClick={() => setEditingReservation(null)}
                      disabled={reservationActionLoading}
                    >
                      Atšaukti
                    </button>
                  </form>
                </div>
              </div>
            )}
            {deletingReservationId !== null && (
              <div className="modal-overlay">
                <div
                  className="reservation-modal"
                  role="dialog"
                  aria-modal="true"
                  aria-labelledby="delete-reservation-title"
                >
                  <button
                    type="button"
                    className="modal-close"
                    onClick={() => setDeletingReservationId(null)}
                    aria-label="Uždaryti"
                    disabled={reservationActionLoading}
                  >
                    ×
                  </button>

                  <p className="eyebrow">PATVIRTINIMAS</p>
                  <h2 id="delete-reservation-title">Ištrinti rezervaciją?</h2>

                  <p>
                    Ar tikrai norite ištrinti šią rezervaciją?
                    Šio veiksmo atšaukti nepavyks.
                  </p>

                  <div className="reservation-actions">
                    <button
                      type="button"
                      className="primary-button"
                      onClick={() => handleDeleteReservation(deletingReservationId)}
                      disabled={reservationActionLoading}
                    >
                      {reservationActionLoading ? 'Trinama...' : 'Taip, ištrinti'}
                    </button>

                    <button
                      type="button"
                      className="test-button"
                      onClick={() => setDeletingReservationId(null)}
                      disabled={reservationActionLoading}
                    >
                      Atšaukti
                    </button>
                  </div>
                </div>
              </div>
            )}
          </section>

          <section className="booking-section" id="contact">
            <p className="eyebrow">LAIKAS SAU</p>
            <h2>Jūsų grožio ritualas prasideda čia.</h2>
            <p>
              Išsirinkite saloną, paslaugą ir patogų vizito laiką.
            </p>

            <form className="booking-form" onSubmit={handleBookingSubmit}>
              <div className="form-group">
                <label htmlFor="salon">Pasirinkite saloną *</label>
                <select
                  id="salon"
                  value={selectedSalonId}
                  onChange={(event) => {
                    setSelectedSalonId(event.target.value)
                    setSelectedServiceId('')
                  }}
                  required
                  disabled={loadingSalons || salons.length === 0}
                >
                  <option value="">Pasirinkite saloną</option>
                  {salons.map((salon) => (
                    <option key={salon.id} value={salon.id}>
                      {salon.name}
                    </option>
                  ))}
                </select>
              </div>

              <div className="form-group">
                <label htmlFor="service">Pasirinkite paslaugą *</label>
                <select
                  id="service"
                  value={selectedServiceId}
                  onChange={(event) => setSelectedServiceId(event.target.value)}
                  required
                  disabled={
                    !selectedSalonId ||
                    loadingServices ||
                    availableServices.length === 0
                  }
                >
                  <option value="">
                    {!selectedSalonId
                      ? 'Pirmiausia pasirinkite saloną'
                      : availableServices.length === 0
                        ? 'Šiuo metu paslaugų nėra'
                        : 'Pasirinkite paslaugą'}
                  </option>

                  {availableServices.map((service) => (
                    <option key={service.id} value={service.id}>
                      {service.name} — {Number(service.price).toFixed(2)} €
                      ({service.duration_minutes} min.)
                    </option>
                  ))}
                </select>
              </div>

              <div className="form-group">
                <label htmlFor="clientName">Vardas ir pavardė *</label>
                <input
                  id="clientName"
                  type="text"
                  value={clientName}
                  onChange={(event) => setClientName(event.target.value)}
                  placeholder="Įveskite savo vardą"
                  required
                />
              </div>

              <div className="form-group">
                <label htmlFor="clientEmail">El. paštas *</label>
                <input
                  id="clientEmail"
                  type="email"
                  value={clientEmail}
                  onChange={(event) => setClientEmail(event.target.value)}
                  placeholder="vardas@example.com"
                  required
                />
              </div>

              <div className="form-group">
                <label htmlFor="clientPhone">Telefono numeris</label>
                <input
                  id="clientPhone"
                  type="tel"
                  value={clientPhone}
                  onChange={(event) => setClientPhone(event.target.value)}
                  placeholder="+370..."
                />
              </div>

              <div className="form-group">
                <label htmlFor="reservationDateTime">Vizito data ir laikas *</label>
                <input
                  id="reservationDateTime"
                  type="datetime-local"
                  value={reservationDateTime}
                  onChange={(event) => setReservationDateTime(event.target.value)}
                  min={minDateTime}
                  required
                />
              </div>

              <div className="form-group">
                <label htmlFor="notes">Papildoma informacija</label>
                <textarea
                  id="notes"
                  value={notes}
                  onChange={(event) => setNotes(event.target.value)}
                  placeholder="Jeigu turite papildomų pageidavimų..."
                  rows={4}
                />
              </div>

              {bookingMessage && (
                <p className="booking-feedback success">{bookingMessage}</p>
              )}

              {bookingError && (
                <p className="booking-feedback error">{bookingError}</p>
              )}

              <button
                type="submit"
                className="primary-button"
                disabled={bookingLoading || loadingSalons || loadingServices}
              >
                {bookingLoading ? 'Pateikiama...' : 'Pateikti rezervaciją'}
                {!bookingLoading && <span>→</span>}
              </button>

              <p className="form-note">* Privalomi laukai</p>
            </form>
          </section>
        </>
      ) : (
        <AuthForm onAuthenticated={handleAuthenticated} />
      )}

      <footer className="footer">
        <a href="#" className="logo">ÉLÉA<span>.</span></a>
        <p>Grožis prasideda nuo rūpesčio savimi.</p>
        <span>© 2026 ÉLÉA. Visos teisės saugomos.</span>
      </footer>
    </main>
  )
}

export default App