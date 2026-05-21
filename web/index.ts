import type { Plugin } from '#/global'

const pluginConfig: Plugin.PluginConfig = {
  install() {
    console.log('minestorage plugin loaded')
  },
  config: {
    enable: true,
    info: {
      name: 'xjlldw/minestorage',
      version: '1.0.0',
      author: 'xjlldw',
      description: '多厂商云存储中心',
    },
  },
  views: [],
}

export default pluginConfig
