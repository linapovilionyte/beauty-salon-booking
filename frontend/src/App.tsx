import { useEffect, useState } from 'react'
import { getSalons } from './services/salonService'
import { getServices } from './services/serviceService'
import { createReservation } from './services/reservationService'
import type { Salon, Service } from './types'
import './App.css'

function App() {
  const [salons, setSalons] = useState<Salon[]>([])
  const [loadingSalons, setLoadingSalons] = useState(true)
  const [salonError, setSalonError] = useState('')

  const [services, setServices] = useState<Service[]>([])
  const [loadingServices, setLoadingServices] = useState(true)
  const [serviceError, setServiceError] = useState('')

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

  const minDateTime = new Date(
    Date.now() - new Date().getTimezoneOffset() * 60000,
  )
    .toISOString()
    .slice(0, 16)

  const availableServices = services.filter(
    (service) => service.salon_id === Number(selectedSalonId),
  )

  useEffect(() => {
    const fetchSalons = async () => {
      try {
        const data = await getSalons()
        setSalons(data)
      } catch {
        setSalonError('Nepavyko įkelti salonų. Bandykite dar kartą.')
      } finally {
        setLoadingSalons(false)
      }
    }

    fetchSalons()
  }, [])

  useEffect(() => {
    const fetchServices = async () => {
      try {
        const data = await getServices()
        setServices(data)
      } catch {
        setServiceError('Nepavyko įkelti paslaugų. Bandykite dar kartą.')
      } finally {
        setLoadingServices(false)
      }
    }

    fetchServices()
  }, [])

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
        <a href="#" className="logo">ÉLÉA<span>.</span></a>

        <nav className="nav-links">
          <a href="#home">Pradžia</a>
          <a href="#about">Apie mus</a>
          <a href="#services">Paslaugos</a>
          <a href="#contact">Kontaktai</a>
        </nav>

        <a href="#contact" className="nav-button">
          Rezervuoti vizitą <span>↗</span>
        </a>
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

      <section className="salons-section" id="salons">
        <div className="section-heading">
          <div>
            <p className="eyebrow">MŪSŲ VIETOS</p>
            <h2>Raskite savo saloną</h2>
          </div>
        </div>

        {loadingSalons && <p>Įkeliami salonai...</p>}
        {salonError && <p>{salonError}</p>}

        <div className="salon-grid">
          {salons.map((salon) => (
            <article className="salon-card" key={salon.id}>
              <h3>{salon.name}</h3>
              <p>{salon.address}</p>
              {salon.phone && <p>{salon.phone}</p>}
              {salon.description && <p>{salon.description}</p>}
            </article>
          ))}
        </div>
      </section>

      <section className="services-section" id="services">
        <div className="section-heading">
          <div>
            <p className="eyebrow">KĄ SIŪLOME</p>
            <h2>Mūsų paslaugos</h2>
          </div>
          <a href="#services" className="text-button">
            Visos paslaugos →
          </a>
        </div>

        {loadingServices && <p>Įkeliamos paslaugos...</p>}
        {serviceError && <p>{serviceError}</p>}

        <div className="service-grid">
          {services.map((service, index) => (
            <article className="service-card" key={service.id}>
              <div className="service-card-top">
                <span>{String(index + 1).padStart(2, '0')}</span>
                <span className="service-icon">✧</span>
              </div>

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

      <footer className="footer">
        <a href="#" className="logo">ÉLÉA<span>.</span></a>
        <p>Grožis prasideda nuo rūpesčio savimi.</p>
        <span>© 2026 ÉLÉA. Visos teisės saugomos.</span>
      </footer>
    </main>
  )
}

export default App