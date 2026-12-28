import { Lightbulb, Lamp, Sun, Moon, Blinds, DoorOpen, Warehouse, House, Sofa, BedDouble, CookingPot, Bath, Trees, Fan, Plug, Zap, Thermometer, Camera, Lock, Car, Music, Heart, Star, Droplet } from '@lucide/vue'

export type Named = { id: number; name: string }
export type Scene = Named & { scenarioId: number; enabled: boolean }
export type Widget = Named & Layout & {
  sensorId: number
  kind: 'light' | 'shutter' | 'counter' | 'relay' | 'temperature' | 'motion' | 'meter' | 'unknown'
  value: number | null
  mode?: string
  humidity?: number | null
  component?: string
  label?: string
  actions?: { id: string; name: string }[]
  settings?: string
  description?: string
}
export type Change = { action: string; value?: number; mode?: string }
export type Effect = { kind: string; sensor: number | null; value?: number; mode?: string }

export type Layout = {
  id: number
  width: number
  height: number
  color: string | null
  icon: keyof typeof icons | null
}


export const icons = {
  bulb: [Lightbulb, 'Ampoule'], lamp: [Lamp, 'Lampe'], sun: [Sun, 'Soleil'], moon: [Moon, 'Lune'],
  blinds: [Blinds, 'Volet'], door: [DoorOpen, 'Porte'], garage: [Warehouse, 'Garage'], home: [House, 'Maison'],
  sofa: [Sofa, 'Salon'], bed: [BedDouble, 'Chambre'], kitchen: [CookingPot, 'Cuisine'], bath: [Bath, 'Salle de bain'],
  tree: [Trees, 'Jardin'], fan: [Fan, 'Ventilateur'], plug: [Plug, 'Prise'], bolt: [Zap, 'Électricité'],
  temperature: [Thermometer, 'Température'], camera: [Camera, 'Caméra'], lock: [Lock, 'Serrure'], car: [Car, 'Voiture'],
  music: [Music, 'Musique'], heart: [Heart, 'Cœur'], star: [Star, 'Étoile'], water: [Droplet, 'Eau'],
} as const
